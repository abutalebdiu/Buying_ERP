<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\HR\ProvidentFundTransaction;
use App\Models\HR\SalaryGenerate;
use Barryvdh\DomPDF\Facade\Pdf;

/** The employee's own salary sheets, payslips and provident fund. */
class SalaryController extends Controller
{
    public function index()
    {
        $id = auth('employee')->id();

        return view('employee.salary.index', [
            'pageTitle' => 'My Salary',
            'sheets'    => SalaryGenerate::with('month', 'year', 'payments')->where('employee_id', $id)
                ->where('status', '!=', 'Canceled')->orderByDesc('year_id')->orderByDesc('month_id')->paginate(12),
            'fund'      => ProvidentFundTransaction::where('employee_id', $id)->where('status', 'Active')->orderByDesc('date')->orderByDesc('id')->paginate(12, ['*'], 'fund_page')->withQueryString(),
            'balance'   => ProvidentFundTransaction::balanceFor($id),
        ]);
    }

    public function payslip($id)
    {
        // Looked up through the signed-in employee, so another id is simply not found.
        $sheet = SalaryGenerate::where('employee_id', auth('employee')->id())->where('status', '!=', 'Canceled')
            ->with(['employee:id,name,emp_id,designation,department_id,joindate', 'employee.department:id,name', 'month:id,name', 'year:id,name'])
            ->findOrFail($id);

        return Pdf::loadView('admin.hr.payslips.payslip_pdf', [
            'salaries' => collect([$sheet]),
            'month'    => $sheet->month,
            'year'     => $sheet->year,
        ])->setPaper('a4')->stream('payslip-' . $sheet->month?->name . '-' . $sheet->year?->name . '.pdf');
    }
}
