<?php

namespace App\Http\Controllers\Admin\Logistics;

use App\Http\Controllers\Controller;
use App\Support\Logistics;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Shipment Tracking (design 7.10): every shipment that is still on its way, with its booking and
 * cut-off, planned against actual departure and arrival, the last tracking event, whether it is late,
 * and what its freight bills come to. Delivered shipments stay on the board for 30 days.
 */
class TrackingController extends Controller
{
    public const FILTERS = ['all' => 'All open', 'booked' => 'Booked / not booked', 'in_transit' => 'On the way', 'late' => 'Late', 'arrived' => 'Arrived / delivered'];

    public function board(Request $request)
    {
        $filter = array_key_exists((string) $request->query('state'), self::FILTERS) ? $request->query('state') : 'all';

        $rows = DB::table('shipments as s')->whereNull('s.deleted_at')->where('s.stage', '!=', 'cancelled')
            ->leftJoin('users as b', 'b.id', '=', 's.buyer_id')->leftJoin('users as f', 'f.id', '=', 's.forwarder_id')
            ->leftJoin('ports as lp', 'lp.id', '=', 's.loading_port_id')->leftJoin('ports as dp', 'dp.id', '=', 's.discharge_port_id')
            ->orderByRaw('s.eta is null, s.eta')->orderBy('s.id')->limit(500)
            ->get(['s.*', DB::raw('coalesce(b.code, b.company_name, b.name) as buyer'), DB::raw('coalesce(f.code, f.company_name, f.name) as forwarder'),
                'lp.code as from_port', 'dp.code as to_port'])
            ->map(function ($s) {
                $events = Logistics::events((int) $s->id);
                [$s->state, $s->state_label, $s->state_detail, $s->late_days] = Logistics::state($s, $events);
                $s->departed = Logistics::eventAt($events, 'departed');
                $s->arrived = Logistics::eventAt($events, 'arrived');
                $s->last = $events->last();
                $s->delivered = Logistics::eventAt($events, 'delivered');
                [$s->freight] = Logistics::freight((int) $s->id);
                $s->booking = DB::table('bookings')->whereNull('deleted_at')->where('shipment_id', $s->id)->orderByDesc('id')->first();

                return $s;
            })
            ->reject(fn ($s) => $s->delivered && $s->delivered->lt(now()->subDays(30)));

        $today = now()->startOfDay();
        $totals = (object) [
            'booked' => $rows->whereIn('state', ['draft', 'booked'])->count(),
            'not_booked' => $rows->where('state', 'draft')->count(),
            'cutoffs' => $rows->filter(fn ($s) => $s->state === 'booked' && $s->booking?->cut_off
                && Carbon::parse($s->booking->cut_off)->between(now(), now()->addDays(3)))->count(),
            'moving' => $rows->whereIn('state', ['shipped', 'in_transit', 'late'])->count(),
            'arriving' => $rows->filter(fn ($s) => in_array($s->state, ['shipped', 'in_transit'], true) && $s->eta
                && Carbon::parse($s->eta)->between($today, $today->copy()->addDays(7)))->count(),
            'late' => $rows->where('state', 'late')->count(),
            'arrived' => $rows->whereIn('state', ['arrived', 'cleared', 'delivered'])->count(),
            'freight_due' => (float) DB::table('freight_bills')->whereNull('deleted_at')->sum(DB::raw('base_amount - paid_amount * exchange_rate')),
            'freight_late' => DB::table('freight_bills')->whereNull('deleted_at')->whereColumn('paid_amount', '<', 'amount')
                ->whereNotNull('due_on')->where('due_on', '<', $today->toDateString())->count(),
        ];

        $shown = match ($filter) {
            'booked' => $rows->whereIn('state', ['draft', 'booked']),
            'in_transit' => $rows->whereIn('state', ['shipped', 'in_transit', 'late']),
            'late' => $rows->where('state', 'late'),
            'arrived' => $rows->whereIn('state', ['arrived', 'cleared', 'delivered']),
            default => $rows,
        };
        // Late first, then by how soon they arrive.
        $shown = $shown->sortBy(fn ($s) => [$s->state === 'late' ? 0 : 1, $s->eta ?: '9999-12-31'])->values();
        $pageTitle = __('Shipment Tracking');
        $filters = self::FILTERS;

        return view('admin.logistics.tracking', compact('shown', 'totals', 'filter', 'filters', 'pageTitle'));
    }
}
