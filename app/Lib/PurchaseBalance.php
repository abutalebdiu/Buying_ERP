<?php

namespace App\Lib;

use App\Models\Account\PurchaseReturnPayment;
use App\Models\Order\Purchse;
use Illuminate\Validation\ValidationException;

/**
 * The one place a purchase's money columns are derived. Mirrors OrderBalance.
 *
 *   net   = purchase total − all returns
 *   open  = net − paid (cash + advance + deducted) + refunded by the supplier
 *   due   = open − the share of due payments and settlements that
 *           SupplierBalance gives this purchase
 *
 * A negative due means the supplier owes us for goods sent back after payment.
 * Call refresh() after any change, inside the same transaction.
 */
class PurchaseBalance
{
    /** @return array{returned: float, net: float, paid: float, refunded: float, open: float, adjusted: float, due: float} */
    public static function figures(Purchse $purchase): array
    {
        $returns  = $purchase->purchasereturn()->get(['id', 'amount']);
        $returned = round((float) $returns->sum('amount'), 2);
        $net      = round((float) $purchase->totalamount - $returned, 2);
        $paid     = round((float) $purchase->paidamount($purchase->id), 2);
        $refunded = round((float) PurchaseReturnPayment::whereIn('purchase_return_id', $returns->pluck('id'))->sum('amount'), 2);
        $open     = round($net - $paid + $refunded, 2);
        $adjusted = round((float) $purchase->due_adjusted, 2);

        return [
            'returned' => $returned,
            'net'      => $net,
            'paid'     => $paid,
            'refunded' => $refunded,
            'open'     => $open,
            'adjusted' => $adjusted,
            'due'      => round($open - $adjusted, 2),
        ];
    }

    /** Re-derives this purchase and every other purchase from the same supplier. */
    public static function refresh(Purchse $purchase): array
    {
        SupplierBalance::refresh((int) $purchase->supplier_id, $purchase);

        return self::figures($purchase);
    }

    /** Writes one purchase's columns, taking what it can from the supplier's pool. */
    public static function apply(Purchse $purchase, float $available): float
    {
        $figures = self::figures($purchase);

        if ($figures['net'] < -0.009) {
            throw ValidationException::withMessages([
                'items' => 'The purchase total cannot be less than the amount already returned (' . number_format($figures['returned'], 2) . ').',
            ]);
        }

        $adjusted = round(max(0, min($available, $figures['open'])), 2);
        $due      = round($figures['open'] - $adjusted, 2);

        $purchase->return_amount  = $figures['returned'];
        $purchase->paid_amount    = $figures['paid'];
        $purchase->due_adjusted   = $adjusted;
        $purchase->order_due      = $due;
        $purchase->supplier_due   = round((float) $purchase->previous_due + $due, 2);
        $purchase->payment_status = $due <= 0.009 ? 'Paid' : ($figures['paid'] + $adjusted > 0 ? 'Partial' : 'Unpaid');
        $purchase->save();

        self::refreshReturnStatuses($purchase);

        return $adjusted;
    }

    /** An edit to the purchase may not push its total below what has been paid on it. */
    public static function refreshAfterEdit(Purchse $purchase): void
    {
        $before  = (float) $purchase->order_due + (float) $purchase->due_adjusted;
        $figures = self::refresh($purchase);

        if ($figures['open'] < -0.009 && $figures['open'] < $before - 0.009) {
            throw ValidationException::withMessages([
                'items' => 'The purchase total cannot be less than the amount already paid (' . number_format($figures['paid'], 2) . ').',
            ]);
        }
    }

    /** "Paid" means refunded in full; a return set off against the due stays "Unpaid". */
    private static function refreshReturnStatuses(Purchse $purchase): void
    {
        foreach ($purchase->purchasereturn()->get() as $return) {
            $refunded = (float) PurchaseReturnPayment::where('purchase_return_id', $return->id)->sum('amount');
            $status   = $refunded <= 0 ? 'Unpaid' : ($refunded >= $return->amount - 0.009 ? 'Paid' : 'Partial');

            if ($return->payment_status !== $status) {
                $return->update(['payment_status' => $status]);
            }
        }
    }
}
