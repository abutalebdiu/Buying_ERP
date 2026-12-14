<?php

namespace App\Models\Report;

use App\Lib\ChartOfAccounts;
use App\Models\Account\Account;
use App\Models\Account\LedgerAccount;
use App\Models\Account\PaymentMethod;
use App\Models\Admin;
use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;

/**
 * A fixed asset.
 *
 * What it cost reaches the books in one of two ways (ACC-02 of docs/audit-2026-12-02.md):
 *
 *   paid from an account     a cash book row, module 38 (this model's `PostsToLedger`); the cash
 *                            journal supplies the other side, the asset's own chart account
 *   the owner's contribution  `DocumentJournal::assetContribution()`: Dr the asset account / Cr Capital,
 *   or already owned          for something that was never bought with business money
 *
 * An asset that is neither is not in the books, and `Depreciation` will not depreciate or dispose of it:
 * charging depreciation against an asset that was never debited leaves the balance sheet with negative
 * fixed assets.
 */
class Asset extends Model
{
    use \App\Traits\ComparesNumericStrings;

    use \App\Traits\PostsToLedger;
    use \App\Traits\JournalisesDocument;
    use Searchable;

    protected $guarded = [];

    public function ledgerSpec(): array
    {
        return [
            'module'    => 38,
            'direction' => 'debit',
            'amount'    => $this->paidFromAccount() ? $this->cost() : 0,
            'number'    => 'AST-' . $this->id,
            'date'      => $this->purchase_date ? substr((string) $this->purchase_date, 0, 10) : null,
            'client'    => null,
            'note'      => $this->title,
        ];
    }

    /** Price is per unit; the books carry the whole lot. */
    public function cost(): float
    {
        return round((float) $this->price * max(1, (float) ($this->qty ?: 1)), 2);
    }

    public function paidFromAccount(): bool
    {
        return $this->account_id && !$this->funded_by_capital;
    }

    /** True once its cost has been put on the books by one route or the other. */
    public function inBooks(): bool
    {
        return (bool) ($this->funded_by_capital || $this->account_id);
    }

    /** The chart account it is carried in: its own class, or Equipment until it has one. */
    public function ledgerAccountId(): ?int
    {
        return $this->ledger_account_id
            ? (int) $this->ledger_account_id
            : ((int) LedgerAccount::where('code', ChartOfAccounts::FIXED_ASSETS)->value('id') ?: null);
    }

    /** Depreciation or a sale has built on its cost; the cost fields can no longer move. */
    public function isCommitted(): bool
    {
        return $this->exists && ($this->disposed_at || \DB::table('depreciation_runs')->where('asset_id', $this->id)->exists());
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function account()
    {
        return $this->belongsTo(Account::class, 'account_id');
    }

    public function paymentmethod()
    {
        return $this->belongsTo(PaymentMethod::class, 'payment_method_id');
    }

    public function entryuser()
    {
        return $this->belongsTo(Admin::class,'entry_id');
    }

    public function edituser()
    {
        return $this->belongsTo(Admin::class,'edit_id');
    }

    public function deleteuser()
    {
        return $this->belongsTo(Admin::class,'deleted_id');
    }
}
