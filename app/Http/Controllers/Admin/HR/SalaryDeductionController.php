<?php

namespace App\Http\Controllers\Admin\HR;


use App\Models\HR\Employee;
use App\Models\Setting\Year;
use Illuminate\Http\Request;
use App\Models\Setting\Month;
use App\Models\HR\SalaryDeduction;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Date;

class SalaryDeductionController extends Controller
{
    use \App\Traits\FiltersRequestInput;

    use \App\Traits\AjaxTable;


    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL'       => null,
            'Date'     => 'date',
            'Employee' => 'employee.name',
            'Month'    => 'month.name',
            'Year'     => 'yearname.name',
            'Amount'   => fn ($d) => number_format($d->amount, 2),
            'Note'     => 'note',
            'Status'   => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = SalaryDeduction::query()
            ->with(['employee:id,name', 'month:id,name', 'yearname:id,name'])
            ->latest();

        $this->applySearch($request, $query, ['note', 'employee.name']);
        $this->applyDateRange($request, $query, 'date');

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Salary Deduction List')) {
            return $file;
        }

        $data['totalAmount'] = (clone $query)->reorder()->sum('amount');
        $data['salarydeductions'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.hr.salarydeductions.inc.table', $data)) {
            return $response;
        }

        return view('admin.hr.salarydeductions.view', $data);
    }



    public function create()
    {
        $data['months'] = Month::get();
        $data['years'] = Year::latest()->get();
        $data['employees'] = Employee::get();
        return view('admin.hr.salarydeductions.create',$data);
    }


    public function store(Request $request)
    {
        $request->validate($this->rules());

        SalaryDeduction::create(array_merge($this->safeInput($request), [
            'entry_id' => auth('admin')->user()->id,
            'date' => $request->date ?? Date('Y-m-d'),
            'year' => Date('Y')
        ]));


        $notify[] = ['success', "Deduction successfully Added"];
        return to_route('admin.salarydeduction.index')->withNotify($notify);
    }


    /*
     * show() removed with its route: it was an empty stub, and the view it
     * would have rendered was never written.
     */

    public function edit(SalaryDeduction $salarydeduction)
    {
        $data['months'] = Month::get();
        $data['years'] = Year::latest()->get();
        $data['employees'] = Employee::get();
        return view('admin.hr.salarydeductions.edit',$data,compact('salarydeduction'));
    }


    public function update(Request $request, SalaryDeduction $salarydeduction)
    {
        $request->validate($this->rules());

       $salarydeduction->update(array_merge($this->safeInput($request), [
            'edit_id' => auth('admin')->user()->id,
            'edit_at' => now()
        ]));


        $notify[] = ['success', "Deduction successfully Updated"];
        return to_route('admin.salarydeduction.index')->withNotify($notify);
    }


    public function destroy(SalaryDeduction $salarydeduction)
    {
        $salarydeduction->delete();
        $notify[] = ['success', "Deduction successfully Deleted"];
        return to_route('admin.salarydeduction.index')->withNotify($notify);
    }

    private function rules(): array
    {
        return [
            'employee_id' => 'required|exists:employees,id',
            'month_id'    => 'required|exists:months,id',
            'year_id'     => 'required|exists:years,id',
            'amount'      => 'required|numeric|gt:0|max:999999999',
        ];
    }
}
