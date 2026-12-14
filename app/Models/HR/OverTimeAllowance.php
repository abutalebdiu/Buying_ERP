<?php

namespace App\Models\HR;

use App\Models\Account\Account;
use App\Models\Account\PaymentMethod;
use App\Models\Admin;
use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Overtime paid to an employee on a given date.
 *
 * Dated rather than month-keyed, because overtime is authorised against real
 * days worked. Payroll rolls it up by calendar month when it generates salary —
 * see Employee::overtime().
 */
class OverTimeAllowance extends Model
{
    use \App\Traits\ComparesNumericStrings;

    use \App\Traits\JournalisesDocument;

    use \App\Traits\PostsToLedger;

    public function ledgerSpec(): array
    {
        return [
            'module' => 28,
            'direction' => 'debit',
            'amount' => (float) $this->amount,
            'number' => $this->invoice_no,
            'date' => $this->date,
            'client' => $this->employee_id,
            'note' => 'Over time allowance',
        ];
    }

    use Searchable;
    use SoftDeletes;

    protected $guarded = [];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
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
