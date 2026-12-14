<?php

namespace App\Models\HR;


use App\Models\User;
use App\Traits\Searchable;
use App\Models\HR\Employee;
use App\Models\Account\Account;
use App\Models\HR\SalaryGenerate;
use App\Models\Account\PaymentMethod;
use Illuminate\Database\Eloquent\Model;

class SalaryPaymentHistory extends Model
{
    use \App\Traits\ComparesNumericStrings;

    use \App\Traits\PostsToLedger;

    public function ledgerSpec(): array
    {
        return [
            'module' => 6,
            'direction' => 'debit',
            'amount' => (float) $this->amount,
            'number' => $this->invoice_no,
            'date' => $this->date ?: substr((string) $this->created_at, 0, 10),
            'client' => $this->employee_id,
            'note' => 'Salary payment',
        ];
    }

    protected static function booted(): void
    {
        $refresh = fn ($row) => $row->salarygenerate()->first()?->refreshStatus();

        static::saved($refresh);
        static::deleted($refresh);
    }

    use Searchable;

    protected $guarded = [];

    public function scopeActive($query)
    {
        return $query->where('status', 'Paid');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function salarygenerate()
    {
        return $this->belongsTo(SalaryGenerate::class, 'salary_generate_id');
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
