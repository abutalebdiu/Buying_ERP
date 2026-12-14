<?php

namespace App\Models\Account;

use App\Models\User;
use App\Models\Admin;
use App\Traits\Searchable;
use App\Models\Order\Order;
use Illuminate\Database\Eloquent\Model;

class OrderPayment extends Model
{
    use \App\Traits\ComparesNumericStrings;

    use \App\Traits\JournalisesDocument;

    use Searchable;

    protected $guarded = [];

    /** Refunds already uncovered before this delete, keyed by payment id. */
    private static array $uncoveredBefore = [];

    /**
     * Deleting a payment unwinds everything it did.
     *
     * The controller has always done this by hand. It lives here as well so
     * that anything deleting the row through the model unwinds it too — a
     * **bounced cheque** goes this way (`App\Lib\Cheques::REVERSIBLE`), and
     * without it the money would stay on the books after the bank sent the
     * cheque back. Every step is idempotent, so the controller running the
     * same work afterwards changes nothing.
     */
    protected static function booted(): void
    {
        // A payment agreed with a bank statement may not move. Asked before the
        // row changes, because the cash book row's own guard only fires from
        // the `deleted` hook below — too late to stop it.
        static::saving(function ($payment) {
            // No `return` here on purpose: a saving listener that returns false
            // cancels the save, and `$payment->exists && <void>` is false for
            // every new row.
            if ($payment->exists) {
                \App\Lib\Reconciliation::assertRowsFree(2, $payment->id, 'changed');
            }
        });

        static::deleting(function ($payment) {
            \App\Lib\Reconciliation::assertRowsFree(2, $payment->id, 'deleted');
        });

        static::deleting(function ($payment) {
            $order = Order::find($payment->order_id);

            self::$uncoveredBefore[$payment->id] = $order
                ? \App\Lib\CustomerBalance::uncoveredRefunds((int) $order->customer_id)
                : [];
        });

        static::deleted(function ($payment) {
            // Otherwise the VAT/AIT rows and their ledger entries outlive the
            // payment, and the holding account keeps claiming tax that is gone.
            TaxDeduction::clearFor('order_payments', $payment->id);

            \App\Lib\PaymentLedger::sync(2, $payment->id, (string) $payment->tnx_no, 'credit', 0, []);
            \App\Lib\PaymentLedger::syncAccounts([$payment->account_id]);

            if ($order = Order::find($payment->order_id)) {
                \App\Lib\OrderBalance::refresh($order);
                \App\Lib\CustomerBalance::assertRefundsStillCovered(
                    (int) $order->customer_id,
                    self::$uncoveredBefore[$payment->id] ?? []
                );
            }

            unset(self::$uncoveredBefore[$payment->id]);
        });
    }

    public function scopeActive($query)
    {
        return $query->whereIn('status', ['Paid', 'Unpaid']);
    }

    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id');
    }



    public function paymentmethod()
    {
        return $this->belongsTo(PaymentMethod::class, 'payment_method_id');
    }
    public function account()
    {
        return $this->belongsTo(Account::class, 'account_id');
    }

    public function customer()
    {
        return $this->belongsTo(User::class, 'customer_id');
    }
    public function entryuser()
    {
        return $this->belongsTo(Admin::class, 'entry_id');
    }

    public function edituser()
    {
        return $this->belongsTo(Admin::class, 'edit_id');
    }

    public function deleteuser()
    {
        return $this->belongsTo(Admin::class, 'deleted_id');
    }
}
