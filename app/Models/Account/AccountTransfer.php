<?php

namespace App\Models\Account;

use App\Models\Admin;
use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;

class AccountTransfer extends Model
{
    use \App\Traits\ComparesNumericStrings;

    use Searchable;

    protected $guarded = [];

    public function scopeActive($query)
    {
        return $query->where('status', 'Settled');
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


    public function paymentmethod()
    {
        return $this->belongsTo(PaymentMethod::class,'payment_method_id');
    }
    public function account()
    {
        return $this->belongsTo(Account::class,'account_id');
    }
    public function fromaccount()
    {
        return $this->belongsTo(Account::class,'from_account_id');
    }

    /**
     * The method money left FROM. The table has carried from_payment_method_id
     * since the start but no relation exposed it, so the "from" side of a
     * transfer could only ever show the account, never the method.
     */
    public function frompaymentmethod()
    {
        return $this->belongsTo(PaymentMethod::class, 'from_payment_method_id');
    }








}
