<?php

namespace App\Models\Account;

use App\Models\Admin;
use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use App\Models\Expense\ExpensePaymentHistory;

class CashAdvance extends Model
{
    use Searchable;

    protected $guarded = [];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function depositcashadvance()
    {
        return $this->hasMany(DepositCashAdvance::class, 'cash_advance_id');
    }

    public function expensepaymenthistory()
    {
        return $this->hasMany(ExpensePaymentHistory::class, 'cash_advance_id');
    }


  //  return cash depositcashadvance

    public function returncashadvance()
    {
        return $this->hasMany(ReturnCashAdvance::class, 'cash_advance_id');
    }


    public function balance($id)
    {
        $cashadvance = CashAdvance::find($id);
        $deposit = $cashadvance->depositcashadvance->sum('amount');
        $return = $cashadvance->returncashadvance->sum('amount');
        $expensepayment = $cashadvance->expensepaymenthistory->sum('advance_amount');

        return ($deposit - ($expensepayment + $return));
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
