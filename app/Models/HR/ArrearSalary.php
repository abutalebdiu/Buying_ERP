<?php

namespace App\Models\HR;

use App\Models\Admin;
use App\Models\Setting\Month;
use App\Models\Setting\Year;
use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Salary owed for an earlier month that was under-paid or missed.
 *
 * Two month/year pairs, and they mean different things:
 *   - month_id / year_id        — the payroll run that will pay it out;
 *   - arrear_month_id / year    — the month the shortfall actually belongs to.
 *
 * Keeping both is what makes "paid in June, for March" reportable. Nothing here
 * touches an account: an arrear is settled inside a salary payment, so the money
 * leaves the account once, through payroll, not twice.
 */
class ArrearSalary extends Model
{
    use \App\Traits\ComparesNumericStrings;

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

    /** The payroll month this arrear is paid in. */
    public function month()
    {
        return $this->belongsTo(Month::class, 'month_id');
    }

    public function year()
    {
        return $this->belongsTo(Year::class, 'year_id');
    }

    /** The month the shortfall belongs to. */
    public function arrearmonth()
    {
        return $this->belongsTo(Month::class, 'arrear_month_id');
    }

    public function arrearyear()
    {
        return $this->belongsTo(Year::class, 'arrear_year_id');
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
