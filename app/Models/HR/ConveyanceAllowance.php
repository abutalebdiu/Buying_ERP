<?php

namespace App\Models\HR;

use App\Models\Admin;
use App\Traits\Searchable;
use App\Models\HR\Employee;
use App\Models\Setting\Year;
use App\Models\Setting\Month;
use App\Models\Account\Account;
use App\Models\Account\PaymentMethod;
use Illuminate\Database\Eloquent\Model;

class ConveyanceAllowance extends Model
{
    use \App\Traits\ComparesNumericStrings;

    use \App\Traits\JournalisesDocument;

    use Searchable;

    protected $guarded = [];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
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

    public function conveyanceallowancepayment()
    {
        return $this->hasMany(ConveyanceAllowancePayment::class,'conveyance_allowance_id');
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

    public function paidAmount(?int $except = null): float
    {
        return round((float) $this->conveyanceallowancepayment()->when($except, fn ($q) => $q->where('id', '!=', $except))->sum('amount'), 2);
    }

    public function refreshStatus(): void
    {
        // A claim still waiting for approval (or refused) is not payable.
        if (($this->approval_status ?? 'Approved') !== 'Approved') {
            $this->update(['status' => 'Pending']);

            return;
        }

        $paid = $this->paidAmount();

        $this->update(['status' => $paid <= 0 ? 'Unpaid' : ($paid >= $this->amount - 0.009 ? 'Paid' : 'Partial')]);
    }
}
