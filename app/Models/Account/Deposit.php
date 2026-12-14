<?php

namespace App\Models\Account;

use App\Models\User;
use App\Models\Admin;
use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;

class Deposit extends Model
{
    use \App\Traits\ComparesNumericStrings;

    /**
     * Money in. Saving or deleting a deposit writes, restates or removes its cash book row and re-derives the stored
     * balance of BOTH accounts it touches, so no screen or script can forget (ACC-06 of docs/audit-2026-12-02.md: edit
     * and delete restated the row and left `accounts.main_balance` stale, and moving a deposit left the old account's
     * wrong). It also brings the closed-year lock and the bank-reconciliation freeze that `Withdrawal` already had.
     */
    use \App\Traits\PostsToLedger;

    public function ledgerSpec(): array
    {
        return [
            'module'    => 7,                    // module_types.id 7, Amount Deposit
            'direction' => 'credit',
            'amount'    => (float) $this->amount,
            'number'    => $this->tnx_no,
            'date'      => $this->date,
            'client'    => null,
            'note'      => $this->note,
        ];
    }

    use Searchable;

    protected $guarded = [];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }
    public function paymentmethod()
    {
        return $this->belongsTo(PaymentMethod::class, 'payment_method_id');
    }
    public function account()
    {
        return $this->belongsTo(Account::class, 'account_id');
    }
    public function buyer()
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }
    public function buyeraccount()
    {
        return $this->belongsTo(BuyerAccount::class, 'buyer_account_id');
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
