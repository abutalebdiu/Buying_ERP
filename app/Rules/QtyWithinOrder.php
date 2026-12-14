<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/**
 * Deliveries and size breakdowns may not add up to more than the order line holds.
 * Deliveries may go over by the order's ship tolerance (tolerance_pct); a delivery with no
 * line counts against the whole order. The row being edited is left out of the sum.
 */
class QtyWithinOrder implements ValidationRule
{
    public function __construct(private string $table, private $orderId, private $lineId, private $exceptId = null)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_numeric($value)) {
            return;
        }
        $line = $this->lineId ? DB::table('order_details')->where('id', $this->lineId)->first(['id', 'order_id', 'qty']) : null;
        $orderId = $line->order_id ?? $this->orderId;
        if (! $orderId) {
            return; // the order or line itself is reported missing by its own rule
        }

        $limit = $line ? (float) $line->qty : (float) DB::table('order_details')->where('order_id', $orderId)->sum('qty');
        $tolerance = 0.0;
        if ($this->table === 'order_deliveries') {
            $tolerance = (float) DB::table('orders')->where('id', $orderId)->value('tolerance_pct');
            $limit *= 1 + $tolerance / 100;
        }

        $used = DB::table($this->table)
            ->when($this->table === 'order_deliveries', fn ($q) => $q->whereNull('deleted_at')->where('order_id', $orderId)
                ->when($line, fn ($q) => $q->where('order_detail_id', $line->id)))
            ->when($this->table === 'order_size_breakdowns', fn ($q) => $q->where('order_detail_id', $line->id ?? 0))
            ->when($this->exceptId, fn ($q) => $q->where('id', '!=', $this->exceptId))
            ->sum('qty');

        $left = round($limit - (float) $used, 3);
        if ((float) $value > $left + 0.0005) {
            $what = $line ? __('this order line') : __('this order');
            $fail(__('Only :left more can go on :what (:total in all:tol).', [
                'left' => rtrim(rtrim(number_format(max($left, 0), 3), '0'), '.'),
                'what' => $what,
                'total' => rtrim(rtrim(number_format($limit, 3), '0'), '.'),
                'tol' => $tolerance > 0 ? ', ' . __('with the :pct% ship tolerance', ['pct' => rtrim(rtrim(number_format($tolerance, 2), '0'), '.')]) : '',
            ]));
        }
    }
}
