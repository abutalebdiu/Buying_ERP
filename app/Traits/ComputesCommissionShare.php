<?php

namespace App\Traits;

use App\Models\Order\Order;
use App\Support\OrderMerch;
use Illuminate\Support\Facades\DB;

/**
 * A commission share's amount comes from its order: a percent of the order's commission,
 * so much per piece, or a fixed amount. It is in the order's currency, with the BDT value beside it.
 */
trait ComputesCommissionShare
{
    public static function bootComputesCommissionShare(): void
    {
        static::saving(function ($share) {
            $order = Order::find($share->order_id);
            if (! $order) {
                return;
            }
            $share->amount = self::amountFor($order, $share->basis, (float) $share->rate);
            $share->currency_id = $order->currency_id;
            $share->exchange_rate = (float) ($order->exchange_rate ?: 1);
            $share->base_amount = round($share->amount * $share->exchange_rate, 2);
        });
    }

    public static function amountFor(Order $order, ?string $basis, float $rate): float
    {
        return round(match ($basis) {
            'percent' => OrderMerch::commissionTotal($order) * $rate / 100,
            'per_piece' => (float) $order->orderdetail()->sum('qty') * $rate,
            'fixed' => $rate,
            default => 0.0,
        }, 4);
    }

    /** Who the share is paid to, as a person reads it. */
    public function getPartyLabelAttribute(): string
    {
        if (! $this->party_id) {
            return '';
        }
        if ($this->party_type === 'employee') {
            return (string) DB::table('employees')->where('id', $this->party_id)->value('name');
        }
        $party = DB::table('users')->where('id', $this->party_id)->first(['code', 'company_name', 'name']);

        return $party ? trim(($party->code ? $party->code . ' - ' : '') . ($party->company_name ?: $party->name)) : '';
    }
}
