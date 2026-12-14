<?php

namespace App\Models\Account;

use App\Models\Admin;
use App\Traits\Searchable;
use App\Models\Setting\Year;
use App\Models\Setting\Month;
use App\Models\Account\Account;
use App\Models\Account\PaymentMethod;
use Illuminate\Database\Eloquent\Model;

class CustomerLoan extends Model
{
    use \App\Traits\ComparesNumericStrings;

    use \App\Traits\JournalisesDocument;

    use \App\Traits\PostsToLedger;

    public function ledgerSpec(): array
    {
        return [
            'module' => 23,
            'direction' => 'credit',
            'amount' => (float) $this->amount,
            'number' => '',
            'date' => $this->date,
            'client' => null,
            'note' => $this->note,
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

    public function month()
    {
        return $this->belongsTo(Month::class, 'start_month_id');
    }
    public function year()
    {
        return $this->belongsTo(Year::class, 'year_id');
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
    
    
    public function customerloanpayments()
    {
        return $this->hasMany(CustomerLoanPayment::class,'customer_loan_id','id');
    }
}
