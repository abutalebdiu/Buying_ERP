<?php

namespace App\Models\HR;

 
use App\Models\User;
use App\Traits\Searchable;
use App\Models\HR\Department;
use Illuminate\Support\Facades\Hash;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Also the authenticatable for the `employee` guard (the self-service panel at
 * /employee/*). Only rows with status = 'Active' may sign in — enforced both at
 * login and on every request by EmployeeAuthenticate.
 *
 * NOTE: `employees` has no remember_token column, so remember-me is neutralised
 * at the bottom of this class rather than writing to a column that isn't there.
 */
class Employee extends Authenticatable
{
    use \App\Traits\ComparesNumericStrings;

    use Searchable;

    protected $guarded = [];

    protected $hidden = ['password'];

    /**
     * Hash on assignment. Passwords are hashed by hand at the call site all over
     * this codebase, so accept either: an already-hashed value is stored as-is,
     * a plain one is hashed. Neither path double-hashes.
     */
    public function setPasswordAttribute($value)
    {
        if (blank($value)) {
            $this->attributes['password'] = null;
            return;
        }

        $this->attributes['password'] = empty(password_get_info($value)['algo'])
            ? Hash::make($value)
            : $value;
    }

    /** True only when this employee may use the panel. */
    public function canLogin(): bool
    {
        return $this->status === 'Active' && filled($this->password);
    }

    public function getRememberToken() { return null; }
    public function setRememberToken($value) { }
    public function getRememberTokenName() { return null; }

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function entryuser()
    {
        return $this->belongsTo(User::class, 'entry_id');
    }

    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function edituser()
    {
        return $this->belongsTo(User::class, 'edit_id');
    }

    public function deleteuser()
    {
        return $this->belongsTo(User::class, 'deleted_id');
    }

    public function salary()
    {
        return SalarySetup::where('employee_id',$this->id)->sum('amount');
    }

    
    public function salarysetup($id)
    {
        return SalarySetup::where('employee_id',$id)->sum('amount');
    }

    /**
     * The monthly gross this employee is paid on.
     *
     * Two figures compete for the job. `salary_setups` is the head-wise
     * breakdown (basic, house rent, medical …) and is authoritative when it has
     * been filled in; `employees.salary_amount` is the single figure entered on
     * the employee record. Preferring the breakdown and falling back to the
     * plain figure means payroll produces a real number either way — before
     * this, an employee with no setup rows generated a salary of zero without
     * any complaint.
     */
    public function grosssalary($id = null)
    {
        $id = $id ?: $this->id;

        $setup = (float) SalarySetup::where('employee_id', $id)->where('status', 'Active')->sum('amount');

        if ($setup > 0) {
            return $setup;
        }

        return (float) (self::whereKey($id)->value('salary_amount') ?? 0);
    }

    /**
     * The basic component, which is what statutory deductions are reckoned on.
     *
     * Taken from the salary head literally named "Basic" when the breakdown
     * exists. When it does not, there is no honest way to split the gross, so
     * the gross is returned and the caller's setting decides whether that is
     * acceptable — see the pf_basis general setting.
     */
    public function basicsalary($id = null)
    {
        $id = $id ?: $this->id;

        $basic = (float) SalarySetup::where('employee_id', $id)
            ->where('status', 'Active')
            ->whereHas('salarytype', fn ($q) => $q->where('name', 'like', '%basic%'))
            ->sum('amount');

        return $basic > 0 ? $basic : $this->grosssalary($id);
    }

    /**
     * Arrears being paid out in this payroll month (not the month they are for).
     */
    public function arrear($id, $month_id, $year_id)
    {
        return (float) ArrearSalary::where('employee_id', $id)
            ->where('month_id', $month_id)
            ->where('year_id', $year_id)
            ->where('status', 'Active')
            ->sum('amount');
    }

    /**
     * Overtime falling in a payroll month that payroll still has to pay.
     *
     * Overtime is entered one of two ways, and the difference matters or the
     * money goes out twice:
     *   - with an account chosen, it is settled on the spot — the account is
     *     debited and a ledger row written when the entry is saved;
     *   - with no account, it is left to be paid with the month's salary.
     * Only the second kind belongs in net pay, so only rows with no account are
     * summed here. Everything in the month, both kinds, is overtimetotal().
     *
     * over_time_allowances is dated, not month-keyed, so the calendar month is
     * matched against the date. `months.id` runs 1-12 in order and `years.name`
     * holds the four-digit year, which is what makes that mapping safe.
     */
    public function overtime($id, $month_id, $year_id)
    {
        return $this->overtimeQuery($id, $month_id, $year_id)
            ?->whereNull('account_id')->sum('amount') ?: 0.0;
    }

    /** Everything worked in the month, however it was settled — for payslips. */
    public function overtimetotal($id, $month_id, $year_id)
    {
        return $this->overtimeQuery($id, $month_id, $year_id)?->sum('amount') ?: 0.0;
    }

    private function overtimeQuery($id, $month_id, $year_id)
    {
        $year = \App\Models\Setting\Year::whereKey($year_id)->value('name');

        if (! $year) {
            return null;
        }

        return OverTimeAllowance::where('employee_id', $id)
            ->where('status', 'Active')
            ->whereYear('date', (int) $year)
            ->whereMonth('date', (int) $month_id);
    }

    /** Everything this employee has ever borrowed, interest included. */
    public function loantaken($id = null)
    {
        return (float) Loan::where('employee_id', $id ?: $this->id)
            ->where('status', 'Approved')
            ->sum('total_amount');
    }

    /**
     * Everything repaid, by either route: deducted inside a generated salary,
     * or handed back in cash as a loan return.
     */
    public function loanpaid($id = null)
    {
        $id = $id ?: $this->id;

        $bySalary = (float) SalaryGenerate::where('employee_id', $id)
            ->whereIn('status', ['Generated', 'Paid'])
            ->sum('loan_amount');

        $byReturn = (float) LoanReturn::where('employee_id', $id)
            ->where('status', 'Active')
            ->sum('amount');

        return $bySalary + $byReturn;
    }

    /** What is still owed. Never negative — an overpayment is not a debt. */
    public function loandue($id = null)
    {
        return max(0.0, $this->loantaken($id) - $this->loanpaid($id));
    }

    /**
     * Is this employee a contributing member of the provident fund?
     *
     * Two conditions, both required. `pf_allow` is the company's decision — an
     * employee can be outside the scheme entirely. The qualifying period is the
     * law's: under the Bangladesh Labour Act 2006 s.264(9) a worker becomes
     * entitled after a year's service, and the exact figure is a setting
     * because each fund's trust deed may be more generous than the minimum.
     */
    public function pfEligible($asOf = null): bool
    {
        if ($this->pf_allow !== 'Yes') {
            return false;
        }

        if (blank($this->joindate)) {
            return false;
        }

        $months = (int) (gs('pf_eligibility_months') ?? 12);

        $join = \Carbon\Carbon::parse($this->joindate);
        $when = $asOf ? \Carbon\Carbon::parse($asOf) : \Carbon\Carbon::now();

        if ($join->greaterThan($when)) {
            return false;
        }

        return $join->diffInMonths($when) >= $months;
    }

    /**
     * The figure the contribution percentage is applied to.
     *
     * The Labour Act reckons provident fund on basic wages; some funds use the
     * gross instead, so the basis is a setting. With no salary breakdown on
     * file, basicsalary() already falls back to the gross — there is no honest
     * way to split a single figure.
     */
    public function pfBasis($id = null)
    {
        return gs('pf_basis') === 'gross'
            ? $this->grosssalary($id)
            : $this->basicsalary($id);
    }

    /** The member's own monthly contribution. */
    public function pfEmployeeContribution($id = null): float
    {
        return round($this->pfBasis($id) * (float) (gs('pf_rate') ?? 0) / 100, 2);
    }

    /**
     * The company's contribution. A separate rate rather than a copy of the
     * employee's: the law requires the employer to match, but a fund may pay
     * more, and only a separate setting can express that.
     */
    public function pfEmployerContribution($id = null): float
    {
        return round($this->pfBasis($id) * (float) (gs('pf_employer_rate') ?? 0) / 100, 2);
    }

    /** The current fund balance — summed from the ledger, never cached. */
    public function pfBalance($id = null): float
    {
        return ProvidentFundTransaction::balanceFor($id ?: $this->id);
    }

    public function bonus($id,$month_id,$year_id)
    {
        return SalaryBonusSetup::where('employee_id',$id)->where('month_id',$month_id)->where('year_id',$year_id)->sum('amount');
    }

    public function loan($id,$month_id,$year_id)
    {
        return \App\Lib\EmployeeLoans::installment((int) $id, (int) $month_id, (int) $year_id);
    }

    /**
     * The monthly salary that applied in a payroll month: an increment counts
     * from its effective month, so earlier months are still paid the old figure.
     */
    public function salaryFor($month_id, $year_id): float
    {
        $years  = \App\Models\Setting\Year::pluck('name', 'id');
        $period = fn ($month, $year) => (int) ($years[$year] ?? 0) * 100 + (int) $month;
        $target = $period($month_id, $year_id);

        $pending = SalaryIncrement::where('employee_id', $this->id)->where('status', 'Active')->get()
            ->filter(fn ($i) => $period($i->effective_month_id, $i->effective_year_id) > $target)
            ->sortBy([
                fn ($a, $b) => $period($a->effective_month_id, $a->effective_year_id) <=> $period($b->effective_month_id, $b->effective_year_id),
                ['id', 'asc'],
            ])
            ->first();

        return $pending ? (float) $pending->previous_amount : (float) $this->grosssalary($this->id);
    }

    /** Sets a new monthly salary, keeping the head-wise breakdown adding up to it. */
    public function applySalary(float $amount): void
    {
        $heads = SalarySetup::where('employee_id', $this->id)->where('status', 'Active')->orderByDesc('amount')->get();
        $total = (float) $heads->sum('amount');

        if ($total > 0) {
            $left = round($amount, 2);

            // The largest head takes the rounding difference.
            foreach ($heads->slice(1) as $head) {
                $head->amount = round($head->amount * $amount / $total, 2);
                $left = round($left - $head->amount, 2);
                $head->save();
            }

            $heads->first()->update(['amount' => $left]);
        }

        $this->salary_amount = $amount;
        $this->edit_id       = auth('admin')->id();
        $this->edit_at       = now();
        $this->save();
    }

    public function salarydeduction($id,$month_id,$year_id)
    {
        return SalaryDeduction::where('employee_id',$id)->where('month_id',$month_id)->where('year_id',$year_id)->sum('amount');
    }
    
    public function advancesalary($id,$month_id,$year_id)
    {
        return SalaryAdvance::where('employee_id',$id)->where('month_id',$month_id)->where('year_id',$year_id)
            ->whereNotIn('status', ['Pending', 'Cancel', 'Deleted'])->sum('amount');
    }


    /**
     * Net pay for one payroll month.
     *
     * Earnings first, then what comes off. Arrears and overtime were added when
     * those modules landed — they are earnings, so they are paid, not merely
     * recorded. The salary basis is grosssalary(), so an employee with no
     * head-wise breakdown is paid their salary_amount instead of zero.
     */
    public function payableamount($id,$month_id,$year_id)
    {
         // The provident fund deduction is the member's own share only. The
         // employer's match is the company's cost, not the employee's, so it
         // never comes off take-home pay.
         $pf = $this->pfEligible() ? $this->pfEmployeeContribution($id) : 0.0;

         return $this->grosssalary($id)
                    +  self::bonus($id,$month_id,$year_id)
                    +  $this->arrear($id,$month_id,$year_id)
                    +  $this->overtime($id,$month_id,$year_id)
                    -  self::advancesalary($id,$month_id,$year_id)
                    -  self::salarydeduction($id,$month_id,$year_id)
                    -  self::loan($id,$month_id,$year_id)
                    -  $pf;
    }



    public function unpaidsalary()
    {
        return $this->hasMany(SalaryGenerate::class,'employee_id')->with(['month','year']);
    }

}
