<?php

namespace App\Lib;

use App\Models\Account\OrderReturnPayment;
use App\Models\Order\Order;
use Illuminate\Validation\ValidationException;

/**
 * The one place a sale order's money columns are derived.
 *
 *   net   = order total − all returns
 *   open  = net − settled (cash + advance + deducted) + refunded to the customer
 *   due   = open − the share of the customer's due payments and settlements
 *           that CustomerBalance gives this order
 *
 * Profit is net − tax still billed − cost: VAT and AIT belong to the government,
 * whether the customer pays them to us or withholds them.
 *
 * A negative due is credit the customer holds: they paid for goods they have
 * since returned. It is what a return payment may refund.
 *
 * Everything is re-summed from the source rows rather than adjusted in place, so
 * adding, editing and deleting a payment or return all arrive at the same figure.
 * Call refresh() after any of them, inside the same transaction.
 */
class OrderBalance
{
    /** @return array{returned: float, return_cost: float, tax: float, net: float, paid: float, refunded: float, open: float, adjusted: float, due: float} */
    public static function figures(Order $order): array
    {
        $returns  = $order->orderreturn()->get(['id', 'totalamount', 'purchase_total', 'vat_amount', 'ait_amount']);
        $returned = round((float) $returns->sum('totalamount'), 2);
        $net      = round((float) $order->totalamount - $returned, 2);
        $paid     = round((float) $order->paidamount($order->id), 2);
        $refunded = round((float) OrderReturnPayment::whereIn('order_return_id', $returns->pluck('id'))->sum('amount'), 2);
        $open     = round($net - $paid + $refunded, 2);
        $adjusted = round((float) $order->due_adjusted, 2);

        return [
            'returned'    => $returned,
            'return_cost' => round((float) $returns->sum('purchase_total'), 2),
            'tax'         => round((float) $order->vat_amount + (float) $order->ait_amount
                - (float) $returns->sum('vat_amount') - (float) $returns->sum('ait_amount'), 2),
            'net'         => $net,
            'paid'        => $paid,
            'refunded'    => $refunded,
            'open'        => $open,
            'adjusted'    => $adjusted,
            'due'         => round($open - $adjusted, 2),
        ];
    }

    /**
     * Re-derives this order and, because they share one pool of due payments,
     * every other order of the same customer.
     */
    public static function refresh(Order $order): array
    {
        CustomerBalance::refresh((int) $order->customer_id, $order);

        return self::figures($order);
    }

    /** Writes one order's columns, taking what it can from the customer's pool. */
    public static function apply(Order $order, float $available): float
    {
        $figures = self::figures($order);

        if ($figures['net'] < -0.009) {
            throw ValidationException::withMessages([
                'items' => 'The order total cannot be less than the amount already returned (' . number_format($figures['returned'], 2) . ').',
            ]);
        }

        $adjusted = round(max(0, min($available, $figures['open'])), 2);
        $due      = round($figures['open'] - $adjusted, 2);

        $order->load('orderdetail');

        $order->purchase_amount        = $order->orderdetail->sum('purchase_total');
        $order->return_amount          = $figures['returned'];
        $order->return_purchase_amount = $figures['return_cost'];
        $order->net_amount             = $figures['net'];
        $order->profit                 = round($figures['net'] - $figures['tax'] - ($order->purchase_amount - $figures['return_cost']), 2);
        $order->paid_amount            = $figures['paid'];
        $order->due_adjusted           = $adjusted;
        $order->order_due              = $due;
        $order->customer_due           = round((float) $order->previous_due + $due, 2);
        $order->payment_status         = $due <= 0.009 ? 'Paid' : ($figures['paid'] + $adjusted > 0 ? 'Partial' : 'Unpaid');
        $order->save();

        self::refreshReturnStatuses($order);

        return $adjusted;
    }

    /**
     * For edits to the order itself: they may not push the total below what the
     * customer has paid on it. A credit that already existed (from a return) is
     * fine, creating or enlarging one by editing is not.
     */
    public static function refreshAfterEdit(Order $order): void
    {
        $before  = (float) $order->order_due + (float) $order->due_adjusted;
        $figures = self::refresh($order);

        if ($figures['open'] < -0.009 && $figures['open'] < $before - 0.009) {
            throw ValidationException::withMessages([
                'items' => 'The order total cannot be less than the amount already paid (' . number_format($figures['paid'], 2) . ').',
            ]);
        }
    }

    /** "Paid" means refunded in full; a return set off against the due stays "Unpaid". */
    private static function refreshReturnStatuses(Order $order): void
    {
        foreach ($order->orderreturn()->get() as $return) {
            $refunded = (float) OrderReturnPayment::where('order_return_id', $return->id)->sum('amount');
            $status   = $refunded <= 0 ? 'Unpaid' : ($refunded >= $return->totalamount - 0.009 ? 'Paid' : 'Partial');

            if ($return->payment_status !== $status) {
                $return->update(['payment_status' => $status]);
            }
        }
    }
}
