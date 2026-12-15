<?php

namespace App\Http\Controllers\Admin\HR;

 
use App\Models\HR\Employee;
use App\Models\Setting\Year;
use Illuminate\Http\Request;
use App\Models\Setting\Month;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\HR\SalaryGenerate;
use App\Models\HR\ProvidentFundTransaction;
use App\Http\Controllers\Controller;
 

class SalaryGenerateController extends Controller
{
    use \App\Traits\FiltersRequestInput;

    use \App\Traits\AjaxTable;


    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL'             => null,
            'Employee ID'    => 'employee.emp_id',
            'Employee'       => 'employee.name',
            'Month'          => 'month.name',
            'Year'           => 'year.name',
            'Salary'         => fn ($s) => number_format((float) $s->salary_amount, 2),
            'Bonus'          => fn ($s) => number_format((float) $s->bonus_amount, 2),
            'Arrear'         => fn ($s) => number_format((float) $s->arrear_amount, 2),
            'Overtime'       => fn ($s) => number_format((float) $s->overtime_amount, 2),
            'Advance'        => fn ($s) => number_format((float) $s->advance_salary_amount, 2),
            'Loan'           => fn ($s) => number_format((float) $s->loan_amount, 2),
            'Fine'           => fn ($s) => number_format((float) $s->fine_amount, 2),
            'PF'             => fn ($s) => number_format((float) $s->pf_amount, 2),
            // The column is payable_amount; `net_payable_amount` does not exist
            // on salary_generates, so every export printed 0.00 here.
            'Net Payable'    => fn ($s) => number_format((float) $s->payable_amount, 2),
            'Status'         => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = SalaryGenerate::query()
            ->with(['employee:id,emp_id,name', 'month:id,name', 'year:id,name'])
            ->latest();

        foreach (['employee_id', 'month_id', 'year_id'] as $filter) {
            if ($request->$filter) {
                $query->where($filter, $request->$filter);
            }
        }

        $this->applySearch($request, $query, ['employee.emp_id', 'employee.name']);
        // salary_generates is keyed by month_id/year_id, not a date column.

        // Keeps this screen's own PDF layout; Excel comes from the column map.
        static::$pdfRecordsAs = 'salarygenerates';

        if ($file = $this->exportResponse(
            $request, clone $query, $this->exportColumns(), 'Salary Generate List', [],
            'admin.hr.salarygenerates.index_pdf'
        )) {
            return $file;
        }

        $data['salarygenerates'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.hr.salarygenerates.inc.table', $data)) {
            return $response;
        }

        $data['months']    = Month::get();
        $data['years']     = Year::latest()->get();
        $data['employees'] = Employee::get();

        return view('admin.hr.salarygenerates.view', $data);
    }


    public function create()
    {
        $data['months']  = Month::get();
        $data['years']  = Year::latest()->get();
        $data['employees'] = Employee::get();
        return view('admin.hr.salarygenerates.create',$data);
    }

    public function store(Request $request)
    {
        $request->validate([
            'month_id' => 'required|exists:months,id',
            'year_id' => 'required|exists:years,id',
            'employee_id' => 'nullable|exists:employees,id',
            'note' => 'nullable|string|max:1000',
        ]);

        $query = Employee::query();

        if($request->employee_id)
        {
            $query->where('id',$request->employee_id);
        }

        $employees = $query->where('status','Active')->get();

        $month = $request->month_id;
        $year  = $request->year_id;

        $generated = 0;
        $skipped   = 0;
        $notJoined = 0;
        $periodEnd = $this->periodDate($month, $year);

        // One transaction for the whole run: a refusal part-way (a closed year,
        // an overdrawn fund) must not leave half the staff generated and the rest
        // not. The unique key on salary_generates is the backstop for two people
        // pressing Generate together.
        try {
        \Illuminate\Support\Facades\DB::transaction(function () use ($employees, $month, $year, $periodEnd, &$generated, &$skipped, &$notJoined) {
        foreach($employees  as $employee)
        {
            // Re-running a month must not pay anyone twice. An existing row for
            // this employee/month/year is refreshed; one already paid is left
            // exactly as it is, because the money has gone.
            // lockForUpdate: a second run waits here until the first commits, then
            // sees its sheet instead of writing another.
            $salarygenerate = SalaryGenerate::where('employee_id', $employee->id)
                ->where('month_id', $month)
                ->where('year_id', $year)
                ->whereNull('deleted_at')   // a removed sheet is not the month's sheet
                ->lockForUpdate()
                ->first();

            if ($salarygenerate && (in_array($salarygenerate->status, ['Paid', 'Canceled'], true) || $salarygenerate->payments()->exists())) {
                $skipped++;
                continue;
            }

            // Nobody is paid for a month that ended before they joined.
            if (filled($employee->joindate) && substr((string) $employee->joindate, 0, 10) > $periodEnd) {
                $notJoined++;
                continue;
            }

            $salarygenerate ??= new SalaryGenerate();

            $salarygenerate->employee_id            = $employee->id;
            $salarygenerate->month_id               = $month;
            $salarygenerate->year_id                = $year;
            // The salary that applied that month, so a later increment does not
            // reach back.
            $salary = $employee->salaryFor($month, $year);
            $gross  = (float) $employee->grosssalary($employee->id);
            $ratio  = $gross > 0 ? $salary / $gross : 1;

            $parts = [
                'salary_amount'         => $salary,
                'advance_salary_amount' => (float) $employee->advancesalary($employee->id, $month, $year),
                'bonus_amount'          => (float) $employee->bonus($employee->id, $month, $year),
                'arrear_amount'         => (float) $employee->arrear($employee->id, $month, $year),
                // Only the overtime still waiting to be paid — anything already
                // settled from an account is excluded, or it would go out twice.
                'overtime_amount'       => (float) $employee->overtime($employee->id, $month, $year),
                'fine_amount'           => (float) $employee->salarydeduction($employee->id, $month, $year),
                'pf_amount'             => $employee->pfEligible() ? round($employee->pfEmployeeContribution($employee->id) * $ratio, 2) : 0.0,
            ];

            // The instalment is limited to what is owed and to what the pay can bear.
            $room = max(0, SalaryGenerate::netOf($parts));
            $parts['loan_amount'] = round(min($room, \App\Lib\EmployeeLoans::installment($employee->id, $month, $year, $salarygenerate->id)), 2);

            $salarygenerate->forceFill($parts);
            $salarygenerate->payable_amount         = SalaryGenerate::netOf($parts);
            $salarygenerate->entry_id               =  auth('admin')->user()->id;
            $salarygenerate->status                 = 'Generated';
            $salarygenerate->save();

            $this->postProvidentFund($employee, $salarygenerate, $ratio);

            $generated++;
        }
        });
        } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
            // Lost a race with another run for the same month. Nothing was kept.
            return back()->withInput()->withErrors(['month_id' => 'Payroll for this month is being generated by someone else right now. Nothing was changed; check the list and try again if anything is missing.']);
        }

        $notify[] = ['success', "Salary generated for {$generated} employees"
            . ($skipped ? " ({$skipped} already paid — left untouched)" : '')
            . ($notJoined ? " ({$notJoined} had not joined yet)" : '')];
        return to_route('admin.salarygenerate.index')->withNotify($notify);
    }

    /**
     * The month's provident fund movements for one employee.
     *
     * Both shares are written: the member's, which is deducted from pay, and
     * the company's match, which is not. They are tied to this salary row, so
     * re-generating the month replaces them rather than adding a second set —
     * which is what a plain insert would have done.
     *
     * The four pf_* columns on salary_generates have existed since the schema
     * was written and nothing ever wrote to them. They are the payslip's record
     * of the deduction, so they are filled here:
     *   pf_amount          the member's share this month
     *   tetra_pf_amount    the company's share this month
     *   previous_pf_amount the fund balance before this month
     *   total_pf_amount    the fund balance after it
     */
    private function postProvidentFund(Employee $employee, SalaryGenerate $salarygenerate, float $ratio = 1): void
    {
        // Replace, never duplicate. Row by row through the model, so its delete
        // hooks run; a query-builder delete skips them.
        ProvidentFundTransaction::where('salary_generate_id', $salarygenerate->id)->get()->each->forceDelete();

        if (! $employee->pfEligible()) {
            $salarygenerate->pf_amount          = 0;
            $salarygenerate->tetra_pf_amount    = 0;
            $salarygenerate->previous_pf_amount = ProvidentFundTransaction::balanceFor($employee->id);
            $salarygenerate->total_pf_amount    = $salarygenerate->previous_pf_amount;
            $salarygenerate->save();

            return;
        }

        $own     = round($employee->pfEmployeeContribution($employee->id) * $ratio, 2);
        $company = round($employee->pfEmployerContribution($employee->id) * $ratio, 2);
        $before  = ProvidentFundTransaction::balanceFor($employee->id);

        // Dated to the payroll month rather than today, so a month generated
        // late still lands in the right place on the member's statement.
        $date = $this->periodDate($salarygenerate->month_id, $salarygenerate->year_id);

        foreach (['employee' => $own, 'employer' => $company] as $type => $amount) {
            if ($amount <= 0) {
                continue;
            }

            ProvidentFundTransaction::create([
                'employee_id'        => $employee->id,
                'date'               => $date,
                'month_id'           => $salarygenerate->month_id,
                'year_id'            => $salarygenerate->year_id,
                'type'               => $type,
                // Which side of the fund it belongs to (Step 9). For a
                // contribution the type already says, but the column is what
                // the balances and the forfeiture read.
                'share'              => $type,
                'salary_generate_id' => $salarygenerate->id,
                'amount'             => $amount,
                'balance_after'      => 0,
                'note'               => ucfirst($type) . ' contribution',
                'entry_id'           => auth('admin')->id(),
                'status'             => 'Active',
            ]);
        }

        ProvidentFundTransaction::rebuildBalances($employee->id);

        $salarygenerate->pf_amount          = $own;
        $salarygenerate->tetra_pf_amount    = $company;
        $salarygenerate->previous_pf_amount = $before;
        $salarygenerate->total_pf_amount    = ProvidentFundTransaction::balanceFor($employee->id);
        $salarygenerate->save();
    }

    /** The last day of a payroll month — its natural accounting date. */
    private function periodDate($monthId, $yearId): string
    {
        $year = Year::whereKey($yearId)->value('name') ?: date('Y');

        return date('Y-m-t', strtotime(sprintf('%04d-%02d-01', (int) $year, (int) $monthId)));
    }

    public function show(SalaryGenerate $salarygenerate)
    {
        $employee    = $salarygenerate->employee;
        $salarytypes = \App\Models\HR\SalaryType::get();   // the page also carries the employee's salary setup form

        return view('admin.hr.salarygenerates.show', compact('salarygenerate', 'employee', 'salarytypes'));
    }

    public function edit(SalaryGenerate $salarygenerate)
    {
        $data['months']  = Month::get();
        $data['years']  = Year::latest()->get();
        $data['employees'] = Employee::get();
        return view('admin.hr.salarygenerates.edit', compact('salarygenerate'),$data);
    }

    public function update(Request $request, SalaryGenerate $salarygenerate)
    {
        $amounts = $request->validate([
            'salary_amount'         => 'required|numeric|min:0',
            'advance_salary_amount' => 'required|numeric|min:0',
            'bonus_amount'          => 'required|numeric|min:0',
            'loan_amount'           => 'required|numeric|min:0',
            'fine_amount'           => 'required|numeric|min:0',
        ]);

        $owed = \App\Lib\EmployeeLoans::outstanding((int) $salarygenerate->employee_id, $salarygenerate->id);

        if ($amounts['loan_amount'] > $owed + 0.009) {
            throw \Illuminate\Validation\ValidationException::withMessages(['loan_amount' => 'Only ' . number_format($owed, 2) . ' is owed on loans.']);
        }

        // Net pay is worked out here, never typed.
        $net  = SalaryGenerate::netOf($amounts + $salarygenerate->only(['arrear_amount', 'overtime_amount', 'pf_amount']));
        $paid = $salarygenerate->paidAmount();

        if ($net < 0) {
            throw \Illuminate\Validation\ValidationException::withMessages(['salary_amount' => 'The deductions are more than the pay.']);
        }

        if ($net < $paid - 0.009) {
            throw \Illuminate\Validation\ValidationException::withMessages(['salary_amount' => number_format($paid, 2) . ' is already paid. Net pay cannot be less than that.']);
        }

        $salarygenerate->update($amounts + ['payable_amount' => $net, 'edit_id' => auth('admin')->id(), 'edit_at' => now()]);
        $salarygenerate->refreshStatus();

        return to_route('admin.salarygenerate.index')->withNotify([['success', 'Salary successfully Updated']]);
    }

    public function destroy(SalaryGenerate $salarygenerate)
    {
        if ($salarygenerate->payments()->exists()) {
            return back()->withNotify([['error', 'This salary has payments. Delete the payments first.']]);
        }

        $employeeId = $salarygenerate->employee_id;

        // The fund contributions belong to this salary run. Leaving them behind
        // would have the fund holding money that was never deducted.
        \Illuminate\Support\Facades\DB::transaction(function () use ($salarygenerate, $employeeId) {
            ProvidentFundTransaction::where('salary_generate_id', $salarygenerate->id)->get()->each->forceDelete();
            ProvidentFundTransaction::rebuildBalances($employeeId);

            $salarygenerate->delete();
        });
        $notify[] = ['success', "Salary successfully deleted"];
        return back()->withNotify($notify);
    }
}
