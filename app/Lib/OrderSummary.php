<?php

namespace App\Lib;

use App\Models\Account\OrderReturnPayment;
use App\Models\Order\Order;

/**
 * How one sale order was billed and how it has been settled.
 *
 * Every screen that explains an order — the detail page, the receive-payment
 * form, the collection report — reads this, so they cannot disagree.
 *
 *   base  = sub total − discount           (what is left when all tax is withheld)
 *   total = base + AIT + VAT
 *   net   = total − returns
 *   due   = net − cash − advance − VAT/AIT withheld − other less
 *               − due payments / settlements + refunds
 *
 * `due` is read from the order (OrderBalance keeps it); the rest explains it.
 */
class OrderSummary
{
    /** Relations to eager load before summarising a list of orders. */
    public const WITH = ['orderpayments', 'orderreturn.returnpayments'];

    public static function of(Order $order): array
    {
        $order->loadMissing(self::WITH);

        $payments = $order->orderpayments;
        $returns  = $order->orderreturn;
        $sum      = fn ($rows, string $column) => round((float) $rows->sum($column), 2);

        $cash    = $sum($payments, 'amount');
        $advance = $sum($payments, 'advance_amount');
        $vatCut  = $sum($payments, 'vat_deducted_amount');
        $aitCut  = $sum($payments, 'ait_deducted_amount');
        // Whatever of "less" is not a tax: rounding, bank charge, agreed discount.
        $other   = round($sum($payments, 'less_amount') - $vatCut - $aitCut, 2);

        // Tax that came back with returned goods is no longer billed.
        $vatBilled = round((float) $order->vat_amount - $sum($returns, 'vat_amount'), 2);
        $aitBilled = round((float) $order->ait_amount - $sum($returns, 'ait_amount'), 2);

        $due      = round((float) $order->order_due, 2);
        $adjusted = round((float) $order->due_adjusted, 2);
        $net      = round((float) $order->totalamount - $sum($returns, 'totalamount'), 2);
        $settled  = round($cash + $advance + $vatCut + $aitCut + $other + $adjusted, 2);

        // Withheld tax can only be claimed once its challan is in hand.
        $pending = fn (string $tax) => round((float) $payments
            ->filter(fn ($p) => $p->{$tax . '_deducted_amount'} > 0 && blank($p->{$tax . '_challan_no'}))
            ->sum($tax . '_deducted_amount'), 2);

        return [
            'sub_total' => round((float) $order->sub_total, 2),
            'discount'  => round((float) $order->discount_amount, 2),
            'base'      => round((float) $order->sub_total - (float) $order->discount_amount, 2),
            'ait'       => round((float) $order->ait_amount, 2),
            'vat'       => round((float) $order->vat_amount, 2),
            'total'     => round((float) $order->totalamount, 2),
            'returned'  => $sum($returns, 'totalamount'),
            'net'       => $net,

            'cash'     => $cash,
            'advance'  => $advance,
            'vat_cut'  => $vatCut,
            'ait_cut'  => $aitCut,
            'other'    => $other,
            'adjusted' => $adjusted,
            'settled'  => $settled,
            'refunded' => round((float) $returns->flatMap->returnpayments->sum('amount'), 2),

            'due'    => max(0, $due),
            'credit' => max(0, -$due),

            'vat_billed'    => $vatBilled,
            'ait_billed'    => $aitBilled,
            'vat_remaining' => max(0, round($vatBilled - $vatCut, 2)),
            'ait_remaining' => max(0, round($aitBilled - $aitCut, 2)),
            'vat_pending'   => $pending('vat'),
            'ait_pending'   => $pending('ait'),

            'percent' => $net > 0 ? min(100, max(0, round(($net - max(0, $due)) / $net * 100))) : 100,
        ];
    }
}
