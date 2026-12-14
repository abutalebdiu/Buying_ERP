<?php

namespace App\Lib;

use App\Models\Service\ServiceInvoice;
use App\Models\Service\ServiceInvoicePayment;

/**
 * The one place a service bill's money columns are derived — Step 1 of
 * docs/service-and-banking-plan.md.
 *
 *   settled = cash received + everything settled without cash
 *             (tax the customer withheld, and any discount allowed)
 *   due     = what was billed − settled
 *
 * Never written by hand. Save or delete a payment, then call refresh() in the
 * same transaction, exactly as `App\Lib\OrderBalance` works for a sale.
 *
 * Service money is deliberately **not** part of the customer due — that was
 * the decision in Step 0 of the accounting plan and it still holds. It lives
 * in `1125 Service Bills Receivable` and is read through here, not through
 * `User::receivable()`.
 */
class ServiceBalance
{
    /** refresh() saves the bill, which fires the hook that calls refresh(). */
    private static bool $refreshing = false;

    /** @return array{billed: float, cash: float, less: float, settled: float, due: float, status: string} */
    public static function figures(ServiceInvoice $invoice): array
    {
        $payments = ServiceInvoicePayment::where('service_invoice_id', $invoice->id)->get(['amount', 'less_amount']);

        $billed = $invoice->billed();
        $cash   = round((float) $payments->sum('amount'), 2);
        $less   = round((float) $payments->sum('less_amount'), 2);
        $due    = round($billed - $cash - $less, 2);

        return [
            'billed'  => $billed,
            'cash'    => $cash,
            'less'    => $less,
            'settled' => round($cash + $less, 2),
            'due'     => $due,
            'status'  => self::statusFor($billed, $cash + $less, $due),
        ];
    }

    /** Re-derive and store. Safe to call as often as you like. */
    public static function refresh(ServiceInvoice $invoice): array
    {
        $figures = self::figures($invoice);

        if (self::$refreshing) {
            return $figures;
        }

        // A deleted bill keeps its figures; it is not collectable either way.
        if ($invoice->status === 'Deleted') {
            return $figures;
        }

        self::$refreshing = true;

        try {
            $invoice->forceFill([
                'paid_amount'    => $figures['cash'],
                'less_amount'    => $figures['less'],
                'service_due'    => $figures['due'],
                'payment_status' => $figures['status'],
            ])->save();
        } finally {
            self::$refreshing = false;
        }

        return $figures;
    }

    /** What is still collectable, which is what a receive form may take. */
    public static function outstanding(ServiceInvoice $invoice): float
    {
        return max(0, self::figures($invoice)['due']);
    }

    private static function statusFor(float $billed, float $settled, float $due): string
    {
        if ($billed <= 0) {
            return 'Unpaid';
        }

        if ($due <= 0.009) {
            return 'Paid';
        }

        return $settled > 0.009 ? 'Partial' : 'Unpaid';
    }

    /**
     * Every bill of one customer, for the service statement.
     *
     * @return array{bills: \Illuminate\Support\Collection, billed: float, settled: float, due: float}
     */
    public static function forCustomer(int $customerId): array
    {
        $bills = ServiceInvoice::where('customer_id', $customerId)
            ->where('status', '!=', 'Deleted')
            ->where('approval_status', 'Approved')
            ->orderBy('date')->orderBy('id')->get();

        $billed  = round($bills->sum(fn ($b) => $b->billed()), 2);
        $settled = round((float) $bills->sum(fn ($b) => (float) $b->paid_amount + (float) $b->less_amount), 2);

        return [
            'bills'   => $bills,
            'billed'  => $billed,
            'settled' => $settled,
            'due'     => round($billed - $settled, 2),
        ];
    }
}
