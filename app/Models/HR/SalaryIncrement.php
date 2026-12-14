<?php

namespace App\Models\HR;

use App\Models\Admin;
use App\Models\Setting\Month;
use App\Models\Setting\Year;
use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * One salary rise: what it was, what it became, and when it took effect.
 *
 * The employee's `salary_amount` is still the live figure payroll reads — this
 * table is the history behind it, so a raise can be explained and audited
 * rather than merely observed.
 */
class SalaryIncrement extends Model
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

    public function month()
    {
        return $this->belongsTo(Month::class, 'effective_month_id');
    }

    public function year()
    {
        return $this->belongsTo(Year::class, 'effective_year_id');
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
