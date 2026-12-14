<?php

namespace App\Models\HR;


use App\Models\User;
use App\Traits\Searchable;

use App\Models\HR\Employee;
use App\Models\Setting\Year;

use App\Models\Setting\Month;
use App\Models\Account\Account;
use App\Models\Account\PaymentMethod;
use Illuminate\Database\Eloquent\Model;

class SalaryAdvance extends Model
{
    use \App\Traits\ComparesNumericStrings;

    use \App\Traits\PostsToLedger;

    public function ledgerSpec(): array
    {
        return [
            'module' => 12,
            'direction' => 'debit',
            'amount' => in_array($this->status, ['Pending', 'Cancel', 'Deleted'], true) ? 0.0 : (float) $this->amount,
            'number' => $this->invoice_no,
            'date' => $this->date,
            'client' => $this->employee_id,
            'note' => $this->note,
        ];
    }

    use Searchable;

    protected $guarded = [];

    public function scopeActive($query)
    {
        return $query->where('status', 'Paid');
    }

    public function paymentmethod()
    {
        return $this->belongsTo(PaymentMethod::class, 'payment_method_id');
    }
    public function account()
    {
        return $this->belongsTo(Account::class, 'account_id');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }
    public function month()
    {
        return $this->belongsTo(Month::class, 'month_id');
    }
    public function yearname()
    {
        return $this->belongsTo(Year::class, 'year_id');
    }




    public function entryuser()
    {
        return $this->belongsTo(User::class, 'entry_id');
    }


    public function edituser()
    {
        return $this->belongsTo(User::class, 'edit_id');
    }

    public function deleteuser()
    {
        return $this->belongsTo(User::class, 'deleted_id');
    }
}
