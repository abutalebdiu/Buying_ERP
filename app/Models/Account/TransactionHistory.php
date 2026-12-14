<?php

namespace App\Models\Account;

use App\Models\User;
use App\Models\Admin;
use App\Models\HR\Employee;
use App\Lib\CashJournal;
use App\Lib\Cheques;
use App\Traits\LocksClosedYears;
use App\Traits\LocksReconciled;
use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;

/**
 * The cash book: one row per movement through an account.
 *
 * Single-entry by design and by history. Since Step 3 of
 * docs/accounting-plan.md, saving a row also writes its **double-entry journal
 * entry** — the account is one side, `module_id` decides the other. The hook
 * sits here rather than in the controllers so the two can never drift apart;
 * see `App\Lib\CashJournal`.
 *
 * Which means: never write, update or delete this table with the query builder.
 */
class TransactionHistory extends Model
{
    use \App\Traits\ComparesNumericStrings;

    use LocksClosedYears, LocksReconciled, Searchable;

    protected $guarded = [];

    protected static function booted(): void
    {
        static::saved(fn ($row) => CashJournal::post($row));
        static::deleted(fn ($row) => CashJournal::remove($row));

        // And its cheque, for the same reason and in the same place — see
        // `App\Lib\Cheques`. It does nothing unless the request came from a
        // form carrying the cheque block, so a backfill or a balance refresh
        // cannot disturb one somebody entered.
        static::saved(fn ($row) => Cheques::sync($row));
        static::deleted(fn ($row) => Cheques::remove($row));
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'Settled');
    }
    public function paymentmethod()
    {
        return $this->belongsTo(PaymentMethod::class, 'payment_method_id');
    }
    public function account()
    {
        return $this->belongsTo(Account::class, 'account_id');
    }

    public function client()
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class,'client_id');
    }

    public function moduletype()
    {
        return $this->belongsTo(ModuleType::class, 'module_id');
    }

    /** The bank statement this row was agreed against, if any. */
    public function reconciliation()
    {
        return $this->belongsTo(BankReconciliation::class, 'reconciliation_id');
    }

    /** Signed the way a bank statement reads it: money in is positive. */
    public function signedAmount(): float
    {
        return round($this->cdf_type === 'debit' ? -(float) $this->amount : (float) $this->amount, 2);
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
