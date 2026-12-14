<?php

namespace App\Models\Account;

use App\Models\User;
use App\Models\Admin;
use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;

class OfficeCommission extends Model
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

    public function buyer()
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function account()
    {
        return $this->belongsTo(Account::class,'account_id');
    }
    
    public function fromaccount()
    {
        return $this->belongsTo(Account::class,'from_account_id');
    }

    public function buyeraccount()
    {
        return $this->belongsTo(BuyerAccount::class, 'buyer_account_id');
    }
 
}
