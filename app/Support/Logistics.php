<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Logistics & shipment tracking (design 7.10).
 *
 * A shipment (made in Export documents) gets its forwarder booking, its containers and seals, the
 * events that track it from cargo receipt to delivery, and the freight, C&F and transport bills
 * against it. Nothing here posts to the ledger: bills are recorded with what has been paid, and
 * Finance (design 7.13) posts them later.
 *
 * Tracking reads the events: the departure event is the actual ETD, the arrival event the actual ETA.
 * A shipment that has left and whose planned ETA has passed with no arrival is late.
 */
class Logistics
{
    /** Container sizes with the loadable volume in CBM (inside volume, rounded down). */
    public const SIZES = [
        '20GP' => ['20 ft standard', 33.2],
        '40GP' => ['40 ft standard', 67.7],
        '40HC' => ['40 ft high cube', 76.3],
        '45HC' => ['45 ft high cube', 86.0],
        '20RF' => ['20 ft reefer', 28.3],
        '40RF' => ['40 ft reefer', 67.9],
    ];

    /** Ship modes that move in containers. */
    public const CONTAINER_MODES = ['sea', 'sea_air'];

    /**
     * Tracking events in the order they happen. rank orders the milestones; once means the event is
     * logged once per shipment; shipped means it needs the shipment marked shipped (bill of lading).
     */
    public const EVENTS = [
        'cargo_received' => ['Cargo received by forwarder / CFS', 1, true, false],
        'stuffed' => ['Container stuffed and sealed', 2, true, false],
        'gate_in' => ['Gated in at port / ICD / airport', 3, true, false],
        'customs_cleared' => ['Export customs cleared', 4, true, false],
        'loaded' => ['Loaded on board', 5, true, true],
        'departed' => ['Departed (vessel / flight left)', 6, true, true],
        'transshipment' => ['Transshipment', 7, false, true],
        'arrived' => ['Arrived at port of discharge', 8, true, true],
        'import_cleared' => ['Cleared by import customs', 9, true, true],
        'delivered' => ['Delivered to buyer', 10, true, true],
        'delay' => ['Delay / hold', 0, false, false],
    ];

    /** Events that need a place. */
    public const EVENTS_WITH_PLACE = ['departed', 'transshipment', 'arrived'];

    public const STATE_COLORS = [
        'draft' => 'secondary', 'booked' => 'info', 'shipped' => 'primary', 'in_transit' => 'primary', 'late' => 'danger',
        'arrived' => 'success', 'cleared' => 'success', 'delivered' => 'success', 'cancelled' => 'dark',
    ];

    public static function containerTypes(): array
    {
        $types = [];
        foreach (self::SIZES as $code => [$label, $cbm]) {
            $types[$code] = $label . ' (' . $code . ')';
        }

        return $types + ['LCL' => 'LCL (shared container)'];
    }

    public static function sizeOptions(): array
    {
        return array_map(fn ($s) => $s[0], self::SIZES);
    }

    public static function eventOptions(): array
    {
        return array_map(fn ($e) => $e[0], self::EVENTS);
    }

    public static function eventLabel(?string $event): string
    {
        return __(self::EVENTS[$event][0] ?? (string) $event);
    }

    public static function capacity(?string $size): ?float
    {
        return self::SIZES[$size][1] ?? null;
    }

    public static function shipment($id): ?object
    {
        return is_numeric($id) ? DB::table('shipments')->whereNull('deleted_at')->where('id', $id)->first() : null;
    }

    /** Does the shipment move in containers (sea or sea-air)? Unknown shipments say yes, so nothing extra is asked. */
    public static function usesContainers($shipmentId): bool
    {
        $s = self::shipment($shipmentId);

        return ! $s || in_array($s->ship_mode, self::CONTAINER_MODES, true);
    }

    /* ------------------------------------------------------------------ */
    /*  Container numbers (ISO 6346)                                        */
    /* ------------------------------------------------------------------ */

    public static function cleanContainerNo(?string $no): string
    {
        return strtoupper(preg_replace('/[\s\-]+/', '', (string) $no));
    }

    /** The check digit of an ISO 6346 container number (owner code, category, serial). */
    public static function checkDigit(string $first10): int
    {
        $sum = 0;
        for ($i = 0; $i < 10; $i++) {
            $c = $first10[$i];
            if (ctype_digit($c)) {
                $v = (int) $c;
            } else {
                // A=10 ... Z=38, skipping multiples of 11 (11, 22, 33).
                $v = 10;
                // Step by character code: PHP 8.5 warns on ++ of a letter string.
                for ($l = ord('A'); $l !== ord($c); $l++) {
                    $v++;
                    if ($v % 11 === 0) {
                        $v++;
                    }
                }
            }
            $sum += $v * (2 ** $i);
        }

        return ($sum % 11) % 10;
    }

    /** null when the number is a valid ISO 6346 number, otherwise what is wrong. */
    public static function containerNoProblem(?string $no): ?string
    {
        $no = self::cleanContainerNo($no);
        if (! preg_match('/^[A-Z]{3}[UJZ][0-9]{7}$/', $no)) {
            return __('A container number is 4 letters (owner code ending in U, J or Z) and 7 digits, for example MSKU1234565.');
        }
        $digit = self::checkDigit(substr($no, 0, 10));
        if ($digit !== (int) $no[10]) {
            return __('The last digit of :no should be :d (ISO 6346 check digit). Please check the number on the container.', ['no' => $no, 'd' => $digit]);
        }

        return null;
    }

    /* ------------------------------------------------------------------ */
    /*  Tracking                                                            */
    /* ------------------------------------------------------------------ */

    /** A shipment's events, oldest first. */
    public static function events(int $shipmentId)
    {
        return DB::table('shipment_events')->whereNull('deleted_at')->where('shipment_id', $shipmentId)
            ->orderBy('happened_at')->orderBy('id')->get();
    }

    /** The first time an event was logged on a shipment, if at all. */
    public static function eventAt($events, string $event): ?Carbon
    {
        $e = collect($events)->firstWhere('event', $event);

        return $e ? Carbon::parse($e->happened_at) : null;
    }

    /**
     * Where a shipment stands: [state, label, detail, days late].
     */
    public static function state(object $shipment, $events = null): array
    {
        $events = $events ?? self::events((int) $shipment->id);
        $stage = $shipment->stage ?: 'draft';
        $eta = $shipment->eta ? Carbon::parse($shipment->eta)->startOfDay() : null;
        $today = now()->startOfDay();
        $arrived = self::eventAt($events, 'arrived');
        $departed = self::eventAt($events, 'departed') ?? self::eventAt($events, 'transshipment');

        if ($stage === 'cancelled') {
            return ['cancelled', __('Cancelled'), (string) $shipment->cancel_reason, 0];
        }
        if ($at = self::eventAt($events, 'delivered')) {
            return ['delivered', __('Delivered'), $at->format('d M Y'), self::lateDays($eta, $arrived)];
        }
        if ($at = self::eventAt($events, 'import_cleared')) {
            return ['cleared', __('Cleared at destination'), $at->format('d M Y'), self::lateDays($eta, $arrived)];
        }
        if ($arrived) {
            $late = self::lateDays($eta, $arrived);

            return ['arrived', __('Arrived'), $late > 0 ? __(':n days after the ETA', ['n' => $late]) : __('On time'), $late];
        }
        if ($stage === 'shipped' || $departed) {
            $late = $eta && $eta->lt($today) ? (int) $eta->diffInDays($today) : 0;
            if ($late > 0) {
                return ['late', __('Late'), __('ETA :d passed :n days ago', ['d' => $eta->format('d M'), 'n' => $late]), $late];
            }
            if ($departed) {
                return ['in_transit', __('In transit'), $eta ? __('ETA :d', ['d' => $eta->format('d M Y')]) : __('No ETA yet'), 0];
            }

            return ['shipped', __('Shipped'), __('Departure not logged yet'), 0];
        }
        $booking = DB::table('bookings')->whereNull('deleted_at')->where('shipment_id', $shipment->id)->orderByDesc('id')->first();
        if ($booking) {
            return ['booked', __('Booked'), $booking->cut_off ? __('Cut-off :d', ['d' => Carbon::parse($booking->cut_off)->format('d M H:i')]) : (string) $booking->booking_no, 0];
        }

        return ['draft', __('Not booked'), $shipment->ex_factory_on ? __('Ex-factory :d', ['d' => Carbon::parse($shipment->ex_factory_on)->format('d M Y')]) : '', 0];
    }

    protected static function lateDays(?Carbon $eta, ?Carbon $arrived): int
    {
        return $eta && $arrived && $arrived->copy()->startOfDay()->gt($eta) ? (int) $eta->diffInDays($arrived->copy()->startOfDay()) : 0;
    }

    public static function stateBadge(string $state, string $label): string
    {
        return '<span class="badge bg-' . (self::STATE_COLORS[$state] ?? 'secondary') . '">' . e($label) . '</span>';
    }

    /** Freight, C&F and transport bills of a shipment, in BDT: [billed, paid, due, count]. */
    public static function freight(int $shipmentId): array
    {
        $r = DB::table('freight_bills')->whereNull('deleted_at')->where('shipment_id', $shipmentId)
            ->selectRaw('count(*) n, coalesce(sum(base_amount), 0) billed, coalesce(sum(paid_amount * exchange_rate), 0) paid')->first();

        return [round((float) $r->billed, 2), round((float) $r->paid, 2), round((float) $r->billed - (float) $r->paid, 2), (int) $r->n];
    }

    /** Containers of a shipment: [count, loaded CBM, capacity CBM]. */
    public static function containers(int $shipmentId): array
    {
        $rows = DB::table('containers')->whereNull('deleted_at')->where('shipment_id', $shipmentId)->get(['size', 'cbm']);

        return [$rows->count(), round((float) $rows->sum('cbm'), 3), round((float) $rows->sum(fn ($c) => self::capacity($c->size) ?? 0), 1)];
    }

    /** Containers booked with the forwarder: [count, types]. LCL bookings count no containers. */
    public static function booked(int $shipmentId): array
    {
        $rows = DB::table('bookings')->whereNull('deleted_at')->where('shipment_id', $shipmentId)->get(['container_type', 'container_qty']);
        $types = $rows->filter(fn ($b) => $b->container_type)->map(fn ($b) => $b->container_type === 'LCL' ? 'LCL' : ((int) $b->container_qty . ' x ' . $b->container_type));

        return [(int) $rows->where('container_type', '!=', 'LCL')->sum('container_qty'), $types->implode(', ')];
    }

    public static function money($v): string
    {
        return number_format((float) $v, 2);
    }
}
