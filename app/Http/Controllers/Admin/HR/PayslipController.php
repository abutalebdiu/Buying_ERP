<?php

namespace App\Http\Controllers\Admin\HR;

use App\Http\Controllers\Controller;
use App\Models\HR\Department;
use App\Models\HR\Employee;
use App\Models\HR\SalaryGenerate;
use App\Models\Setting\Month;
use App\Models\Setting\Year;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

/**
 * Printable payslips for a payroll month.
 *
 * Reads generated salary rather than recomputing it: a payslip must show what
 * the employee was actually paid, so if payroll was edited after generation the
 * slip follows the edit, not the formula.
 *
 * Filters narrow from the whole company down to one person — month and year are
 * required because a payslip without a period is meaningless.
 */
class PayslipController extends Controller
{
    public function index(Request $request)
    {
        $data['departments'] = Department::orderBy('position')->get(['id', 'name']);
        $data['months']      = Month::get(['id', 'name']);
        $data['years']       = Year::orderBy('name', 'DESC')->get(['id', 'name']);
        $data['employees']   = Employee::active()->orderBy('name')->get(['id', 'name', 'emp_id']);

        // A count before printing, so nobody generates an empty PDF and wonders
        // whether the feature is broken.
        $data['preview'] = null;

        if ($request->month_id && $request->year_id) {
            $data['preview'] = $this->query($request)->count();
        }

        return view('admin.hr.payslips.index', $data);
    }

    public function print(Request $request)
    {
        $request->validate([
            'month_id'      => 'required|exists:months,id',
            'year_id'       => 'required|exists:years,id',
            'department_id' => 'nullable|exists:departments,id',
            'employee_id'   => 'nullable|exists:employees,id',
        ]);

        $salaries = $this->query($request)
            ->with([
                'employee:id,name,emp_id,designation,department_id,joindate',
                'employee.department:id,name',
                'month:id,name',
                'year:id,name',
            ])
            ->get();

        if ($salaries->isEmpty()) {
            return back()->withNotify([['error', 'No generated salary found for that period.']])->withInput();
        }

        $pdf = Pdf::loadView('admin.hr.payslips.payslip_pdf', [
            'salaries' => $salaries,
            'month'    => Month::find($request->month_id),
            'year'     => Year::find($request->year_id),
        ])->setPaper('a4');

        $name = 'payslip-' . optional(Month::find($request->month_id))->name . '-'
            . optional(Year::find($request->year_id))->name . '.pdf';

        // Streamed rather than downloaded: a payslip run is usually printed, and
        // the browser's viewer is one step closer to the printer.
        return $pdf->stream($name);
    }

    /** One employee's slip, straight from the salary list. */
    public function single(SalaryGenerate $salarygenerate)
    {
        $salarygenerate->load([
            'employee:id,name,emp_id,designation,department_id,joindate',
            'employee.department:id,name',
            'month:id,name',
            'year:id,name',
        ]);

        $pdf = Pdf::loadView('admin.hr.payslips.payslip_pdf', [
            'salaries' => collect([$salarygenerate]),
            'month'    => $salarygenerate->month,
            'year'     => $salarygenerate->year,
        ])->setPaper('a4');

        return $pdf->stream('payslip-' . optional($salarygenerate->employee)->emp_id . '.pdf');
    }

    private function query(Request $request)
    {
        return SalaryGenerate::where('month_id', $request->month_id)
            ->where('year_id', $request->year_id)
            ->where('status', '!=', 'Deleted')
            ->when($request->employee_id, fn ($q) => $q->where('employee_id', $request->employee_id))
            ->when(
                $request->department_id && ! $request->employee_id,
                fn ($q) => $q->whereHas('employee', fn ($e) => $e->where('department_id', $request->department_id))
            );
    }
}
