<?php

namespace App\Models\HR;

use App\Models\User;
 
use App\Traits\Searchable;
use App\Models\HR\Employee;
use App\Models\Setting\Year;
use App\Models\Setting\Month;
use Illuminate\Database\Eloquent\Model;

class SalaryGenerate extends Model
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
    public function year()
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

    protected static function booted(): void
    {
        // Instalments taken from pay change what the employee still owes.
        $refresh = fn ($sheet) => \App\Lib\EmployeeLoans::refresh((int) $sheet->employee_id);

        static::saved($refresh);
        static::deleted($refresh);
    }

    public function payments()
    {
        return $this->hasMany(SalaryPaymentHistory::class, 'salary_generate_id');
    }

    public function paidAmount(?int $except = null): float
    {
        return round((float) $this->payments()->when($except, fn ($q) => $q->where('id', '!=', $except))->sum('amount'), 2);
    }

    /** "Paid" once nothing is left to pay; a cancelled sheet stays cancelled. */
    public function refreshStatus(): void
    {
        if ($this->status === 'Canceled') {
            return;
        }

        $paid = $this->paidAmount();

        $this->update(['status' => $paid > 0 && $paid >= $this->payable_amount - 0.009 ? 'Paid' : 'Generated']);
    }

    /** Net pay from the parts of a sheet. */
    public static function netOf(array $parts): float
    {
        $sum = fn (array $keys) => array_sum(array_map(fn ($k) => (float) ($parts[$k] ?? 0), $keys));

        return round($sum(['salary_amount', 'bonus_amount', 'arrear_amount', 'overtime_amount'])
            - $sum(['advance_salary_amount', 'fine_amount', 'loan_amount', 'pf_amount']), 2);
    }
}
