<?php

namespace App\Rules;

use App\Support\Logistics;
use Carbon\Carbon;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/**
 * A tracking event that fits its shipment.
 *
 * On the event: a milestone is logged once; loading, departure and everything after it need the
 * shipment marked shipped (the bill of lading is out); stuffing is for container shipments only.
 * On the time: milestones keep their order, so an arrival cannot be dated before the departure,
 * nor a departure after the arrival already logged.
 */
class ShipmentEvent implements ValidationRule
{
    private ?int $exceptId;

    public function __construct(private string $check, private $shipmentId = null, private $other = null, $except = null)
    {
        $this->exceptId = is_object($except) ? (int) $except->getKey() : (is_numeric($except) ? (int) $except : null);
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $shipment = Logistics::shipment($this->shipmentId);
        if (! $shipment) {
            return;
        }
        $others = DB::table('shipment_events')->whereNull('deleted_at')->where('shipment_id', $shipment->id)
            ->when($this->exceptId, fn ($q) => $q->where('id', '!=', $this->exceptId))->get();

        $this->check === 'event' ? $this->checkEvent((string) $value, $shipment, $others, $fail) : $this->checkTime($value, $others, $fail);
    }

    private function checkEvent(string $event, object $shipment, $others, Closure $fail): void
    {
        $def = Logistics::EVENTS[$event] ?? null;
        if (! $def) {
            return;
        }
        [, , $once, $needsShipped] = $def;
        if ($once && $others->contains('event', $event)) {
            $fail(__('":e" is already logged for this shipment. Edit that entry instead.', ['e' => Logistics::eventLabel($event)]));
        } elseif ($needsShipped && ($shipment->stage ?: 'draft') !== 'shipped') {
            $fail(__('Mark the shipment shipped first (bill of lading out); then log ":e".', ['e' => Logistics::eventLabel($event)]));
        } elseif ($event === 'stuffed' && ! in_array($shipment->ship_mode, Logistics::CONTAINER_MODES, true)) {
            $fail(__('This shipment does not go in a container, so there is no stuffing to log.'));
        }
    }

    private function checkTime($value, $others, Closure $fail): void
    {
        $rank = Logistics::EVENTS[$this->other][1] ?? 0;
        if (! $rank || ! strtotime((string) $value)) {
            return;
        }
        $at = Carbon::parse($value);
        foreach ($others as $o) {
            $r = Logistics::EVENTS[$o->event ?? ''][1] ?? 0;
            if (! $r || $r === $rank) {
                continue;
            }
            $oAt = Carbon::parse($o->happened_at);
            if ($r < $rank && $at->lt($oAt)) {
                $fail(__('":e" was logged on :d, so this cannot be earlier.', ['e' => Logistics::eventLabel($o->event), 'd' => $oAt->format('d M Y H:i')]));

                return;
            }
            if ($r > $rank && $at->gt($oAt)) {
                $fail(__('":e" was logged on :d, so this cannot be later.', ['e' => Logistics::eventLabel($o->event), 'd' => $oAt->format('d M Y H:i')]));

                return;
            }
        }
    }
}
