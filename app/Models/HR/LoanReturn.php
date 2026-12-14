<?php

namespace App\Models\HR;

use App\Models\Account\Account;
use App\Models\Account\PaymentMethod;
use App\Models\Admin;
use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A loan repaid in cash, outside the monthly salary deduction.
 *
 * Always tied to one loan (`loan_id`), not just to the employee — an employee
 * may hold more than one loan, and a repayment that only knows who paid cannot
 * say which balance it cleared. The employee's loan screens broke on exactly
 * that mistake before.
 */
class LoanReturn extends Model
{
    use \App\Traits\ComparesNumericStrings;

    use \App\Traits\PostsToLedger;

    public function ledgerSpec(): array
    {
        return [
            'module' => 29,
            'direction' => 'credit',
            'amount' => (float) $this->amount,
            'number' => $this->invoice_no,
            'date' => $this->date,
            'client' => $this->employee_id,
            'note' => $this->note ?: 'Employee loan return',
        ];
    }

    use Searchable;
    use SoftDeletes;

    protected $guarded = [];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function loan()
    {
        return $this->belongsTo(Loan::class, 'loan_id');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id');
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
}
