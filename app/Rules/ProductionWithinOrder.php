<?php

namespace App\Rules;

use App\Support\Sourcing;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/**
 * A production stage may not report more pieces in all than the order holds plus its ship
 * tolerance. The report being edited is left out of the sum.
 */
class ProductionWithinOrder implements ValidationRule
{
    public function __construct(private $orderId, private $stage, private $exceptId = null)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_numeric($value) || ! is_numeric($this->orderId) || ! $this->stage) {
            return;
        }
        $orderQty = (float) DB::table('order_details')->where('order_id', $this->orderId)->whereNull('deleted_at')->sum('qty');
        $tolerance = (float) DB::table('orders')->where('id', $this->orderId)->value('tolerance_pct');
        $limit = round($orderQty * (1 + $tolerance / 100), 3);
        $done = (float) DB::table('production_updates')->where('order_id', $this->orderId)->where('stage', $this->stage)
            ->whereNull('deleted_at')->when($this->exceptId, fn ($q) => $q->where('id', '!=', $this->exceptId))->sum('qty');
        $left = round($limit - $done, 3);
        if ((float) $value > $left + 0.0005) {
            $fail(__(':stage has :done pcs already; only :left more fit this order (:total in all:tol).', [
                'stage' => __(Sourcing::PRODUCTION_STAGES[$this->stage ?? ''] ?? $this->stage),
                'done' => Sourcing::qty($done), 'left' => Sourcing::qty(max($left, 0)), 'total' => Sourcing::qty($limit),
                'tol' => $tolerance > 0 ? ', ' . __('with the :pct% ship tolerance', ['pct' => Sourcing::qty($tolerance)]) : '',
            ]));
        }
    }
}
