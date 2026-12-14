<?php

namespace App\Http\Controllers\Admin\HR;

use App\Http\Controllers\Controller;
use App\Models\HR\ArrearSalary;
use App\Models\HR\Department;
use App\Models\HR\Employee;
use App\Models\Setting\Month;
use App\Models\Setting\Year;
use Illuminate\Http\Request;

/**
 * Salary owed for an earlier month, paid out through a later payroll run.
 *
 * No account is touched here on purpose. The arrear is added to net pay by
 * SalaryGenerateController, so the money leaves the account once — when the
 * salary is paid — rather than twice.
 */
class ArrearSalaryController extends Controller
{
    use \App\Traits\AjaxTable;

    protected function exportColumns(): array
    {
        return [
            'SL'          => null,
            'Employee ID' => 'employee.emp_id',
            'Employee'    => 'employee.name',
            'Department'  => 'employee.department.name',
            'Pay In'      => fn ($a) => trim(optional($a->month)->name . ' ' . optional($a->year)->name),
            'Arrear For'  => fn ($a) => trim(optional($a->arrearmonth)->name . ' ' . optional($a->arrearyear)->name),
            'Amount'      => fn ($a) => number_format((float) $a->amount, 2),
            'Note'        => 'note',
            'Status'      => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = ArrearSalary::active()
            ->with([
                'employee:id,name,emp_id,department_id',
                'employee.department:id,name',
                'month:id,name', 'year:id,name',
                'arrearmonth:id,name', 'arrearyear:id,name',
            ])
            ->latest();

        foreach (['employee_id', 'month_id', 'year_id'] as $filter) {
            if ($request->$filter) {
                $query->where($filter, $request->$filter);
            }
        }

        if ($request->department_id) {
            $query->whereHas('employee', fn ($q) => $q->where('department_id', $request->department_id));
        }

        $this->applySearch($request, $query, ['note', 'employee.name', 'employee.emp_id']);
        // Dated by created_at only — the business date here is the month pair.
        $this->applyDateRange($request, $query, 'created_at');

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Arrear Salary List')) {
            return $file;
        }

        $data['totalAmount'] = (clone $query)->reorder()->sum('amount');
        $data['arrears']     = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.hr.arrears.inc.table', $data)) {
            return $response;
        }

        $data['employees']   = Employee::active()->orderBy('name')->get(['id', 'name', 'emp_id']);
        $data['departments'] = Department::orderBy('position')->get(['id', 'name']);
        $data['months']      = Month::get(['id', 'name']);
        $data['years']       = Year::orderBy('name', 'DESC')->get(['id', 'name']);

        return view('admin.hr.arrears.view', $data);
    }

    public function create()
    {
        return view('admin.hr.arrears.create', $this->formData());
    }

    public function store(Request $request)
    {
        $request->validate($this->rules());

        ArrearSalary::create(array_merge($request->only([
            'employee_id', 'month_id', 'year_id', 'arrear_month_id', 'arrear_year_id', 'amount', 'note',
        ]), [
            'entry_id' => auth('admin')->id(),
            'status'   => 'Active',
        ]));

        return to_route('admin.arrearsalary.index')->withNotify([['success', 'Arrear added']]);
    }

    public function show(ArrearSalary $arrearsalary)
    {
        $arrearsalary->load([
            'employee.department', 'month', 'year', 'arrearmonth', 'arrearyear', 'entryuser', 'edituser',
        ]);

        return view('admin.hr.arrears.show', ['arrear' => $arrearsalary]);
    }

    public function edit(ArrearSalary $arrearsalary)
    {
        return view('admin.hr.arrears.edit', array_merge($this->formData(), ['arrear' => $arrearsalary]));
    }

    public function update(Request $request, ArrearSalary $arrearsalary)
    {
        $request->validate($this->rules());

        $arrearsalary->update(array_merge($request->only([
            'employee_id', 'month_id', 'year_id', 'arrear_month_id', 'arrear_year_id', 'amount', 'note',
        ]), [
            'edit_id' => auth('admin')->id(),
            'edit_at' => now(),
        ]));

        return to_route('admin.arrearsalary.index')->withNotify([['success', 'Arrear updated']]);
    }

    public function destroy(ArrearSalary $arrearsalary)
    {
        $arrearsalary->deleted_id = auth('admin')->id();
        $arrearsalary->save();
        $arrearsalary->delete();

        return back()->withNotify([['success', 'Arrear deleted']]);
    }

    private function rules(): array
    {
        return [
            'employee_id'     => 'required|exists:employees,id',
            'month_id'        => 'required|exists:months,id',
            'year_id'         => 'required|exists:years,id',
            'arrear_month_id' => 'nullable|exists:months,id',
            'arrear_year_id'  => 'nullable|exists:years,id',
            'amount'          => 'required|numeric|min:0.01',
            'note'            => 'nullable|string',
        ];
    }

    private function formData(): array
    {
        return [
            'employees' => Employee::active()->orderBy('name')->get(['id', 'name', 'emp_id']),
            'months'    => Month::get(['id', 'name']),
            'years'     => Year::orderBy('name', 'DESC')->get(['id', 'name']),
        ];
    }
}
