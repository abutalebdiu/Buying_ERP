<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Sourcing, factory PO and production follow-up (design 7.6, Decisions Master D02, D04, D06).
 *
 * A factory is chosen from quotes on an RFQ; the choice is written up in a comparative statement
 * that someone other than its maker approves. The factory PO is placed on a confirmed order, line
 * by line, and may not hold more than an order line plus the order's ship tolerance. Once issued,
 * a PO is fixed. Production is reported against the order by stage, from a factory holding a PO.
 */
class Sourcing
{
    /** Where a factory PO can go next. */
    public const STAGES = [
        'draft' => ['issued', 'cancelled'],
        'issued' => ['closed', 'cancelled'],
        'closed' => [],
        'cancelled' => [],
    ];

    public const STAGE_LABELS = ['draft' => 'Draft', 'issued' => 'Issued', 'closed' => 'Closed', 'cancelled' => 'Cancelled'];

    public const STAGE_COLORS = ['draft' => 'secondary', 'issued' => 'primary', 'closed' => 'success', 'cancelled' => 'danger'];

    public const PRODUCTION_STAGES = ['cutting' => 'Cutting', 'sewing' => 'Sewing', 'finishing' => 'Finishing', 'packing' => 'Packing'];

    /** Order statuses that may take a factory PO, a booking or a production report. */
    public const SOURCING_ORDER_STATUSES = ['Confirmed', 'In production'];

    /** The most an order line may be sourced: its qty plus the order's ship tolerance. */
    public static function lineLimit(int $lineId): array
    {
        $line = DB::table('order_details as d')->join('orders as o', 'o.id', '=', 'd.order_id')
            ->where('d.id', $lineId)->first(['d.qty', 'o.tolerance_pct']);
        if (! $line) {
            return [0.0, 0.0];
        }
        $tolerance = (float) $line->tolerance_pct;

        return [round((float) $line->qty * (1 + $tolerance / 100), 3), $tolerance];
    }

    /** How much of an order line is already on factory POs that are not cancelled. */
    public static function lineOnPos(int $lineId, ?int $exceptLineId = null): float
    {
        return (float) DB::table('factory_po_lines as l')->join('factory_pos as p', 'p.id', '=', 'l.factory_po_id')
            ->where('l.order_detail_id', $lineId)->whereNull('p.deleted_at')->where('p.stage', '!=', 'cancelled')
            ->when($exceptLineId, fn ($q) => $q->where('l.id', '!=', $exceptLineId))
            ->sum('l.qty');
    }

    /** Qty per production stage for an order (all factories). */
    public static function production(int $orderId): array
    {
        $rows = DB::table('production_updates')->where('order_id', $orderId)->whereNull('deleted_at')
            ->groupBy('stage')->selectRaw('stage, sum(qty) as qty, sum(defect_qty) as defects')->get()->keyBy('stage');

        $out = [];
        foreach (self::PRODUCTION_STAGES as $key => $label) {
            $out[$key] = ['label' => $label, 'qty' => (float) ($rows[$key]->qty ?? 0), 'defects' => (float) ($rows[$key]->defects ?? 0)];
        }

        return $out;
    }

    /** An order line as people read it: style (or product), colour and qty. */
    public static function lineLabel($lineId, bool $withOrder = true): string
    {
        if (! $lineId) {
            return '';
        }
        $l = DB::table('order_details as d')->leftJoin('orders as o', 'o.id', '=', 'd.order_id')
            ->leftJoin('styles as s', 's.id', '=', 'd.style_id')->leftJoin('products as p', 'p.id', '=', 'd.product_id')
            ->leftJoin('colors as c', 'c.id', '=', 'd.color_id')->where('d.id', $lineId)
            ->first(['o.oid', 'o.id as order_id', 's.style_no', 'p.name', 'c.name as color', 'd.qty']);
        if (! $l) {
            return '';
        }
        $name = collect([$l->style_no ?: $l->name, $l->color])->filter()->implode(' · ');

        return ($withOrder ? ($l->oid ?: 'Order #' . $l->order_id) . ' - ' : '') . $name . ' (' . self::qty($l->qty) . ' ' . __('pcs') . ')';
    }

    /** A PO that already holds lines of its order stays on that order. */
    public static function keepOrderRule($po): \Closure
    {
        return function ($attribute, $value, $fail) use ($po) {
            $po = is_object($po) ? $po : ($po ? DB::table('factory_pos')->where('id', $po)->first() : null);
            if ($po && (int) $po->order_id !== (int) $value && DB::table('factory_po_lines')->where('factory_po_id', $po->id)->exists()) {
                $fail(__('This PO already has lines from its order. Remove the lines before moving it to another order.'));
            }
        };
    }

    public static function qty($value): string
    {
        return rtrim(rtrim(number_format((float) $value, 3), '0'), '.');
    }
}
