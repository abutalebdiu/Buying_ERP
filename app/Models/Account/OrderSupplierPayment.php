<?php

namespace App\Models\Account;

use App\Models\User;
use App\Models\Admin;
use App\Traits\Searchable;

use App\Models\Order\Purchse;
use Illuminate\Database\Eloquent\Model;

class OrderSupplierPayment extends Model
{
    use \App\Traits\ComparesNumericStrings;

    use \App\Traits\JournalisesDocument;

    use \App\Traits\GuardsAccountBalance;

    /** @return array{0: ?int, 1: float} cash paid; advance and deductions take nothing from the account */
    public function outgoing(): array
    {
        return [$this->account_id, (float) $this->amount];
    }

    use Searchable;

    protected $guarded = ['id'];

    /** Refunds already uncovered before this delete, keyed by payment id. */
    private static array $uncoveredBefore = [];

    /**
     * Deleting a payment unwinds everything it did — see the same hook on
     * `OrderPayment` for why it is on the model and not only in the
     * controller. A bounced cheque is what needs it.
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
                \App\Lib\Reconciliation::assertRowsFree(3, $payment->id, 'changed');
            }
        });

        static::deleting(function ($payment) {
            \App\Lib\Reconciliation::assertRowsFree(3, $payment->id, 'deleted');
        });

        static::deleting(function ($payment) {
            $purchase = Purchse::find($payment->purchase_id);

            self::$uncoveredBefore[$payment->id] = $purchase
                ? \App\Lib\SupplierBalance::uncoveredRefunds((int) $purchase->supplier_id)
                : [];
        });

        static::deleted(function ($payment) {
            TaxDeduction::clearFor('order_supplier_payments', $payment->id);

            \App\Lib\PaymentLedger::sync(3, $payment->id, (string) $payment->tnx_no, 'debit', 0, []);
            \App\Lib\PaymentLedger::syncAccounts([$payment->account_id]);

            if ($purchase = Purchse::find($payment->purchase_id)) {
                \App\Lib\PurchaseBalance::refresh($purchase);
                \App\Lib\SupplierBalance::assertRefundsStillCovered(
                    (int) $purchase->supplier_id,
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

    public function supplier()
    {
        return $this->belongsTo(User::class, 'supplier_id');
    }
    public function buyer()
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }
    public function purchase()
    {
        return $this->belongsTo(Purchse::class, 'purchase_id');
    }

    public function paymentmethod()
    {
        return $this->belongsTo(PaymentMethod::class, 'payment_method_id');
    }
    public function account()
    {
        return $this->belongsTo(Account::class, 'account_id');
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
