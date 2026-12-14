<?php
namespace App\Http\Controllers\Admin\HR;

use App\Models\HR\Employee;
use App\Models\Setting\Year;
use Illuminate\Http\Request;
use App\Models\Setting\Month;
use App\Models\HR\SalaryBonusSetup;
use App\Http\Controllers\Controller;


class SalaryBonusSetupController extends Controller
{
    use \App\Traits\FiltersRequestInput;

    use \App\Traits\AjaxTable;


    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL'       => null,
            'Employee' => 'employee.name',
            'Month'    => 'month.name',
            'Year'     => 'year.name',
            'Amount'   => fn ($b) => number_format($b->amount, 2),
            'Reason'   => 'reason',
            'Status'   => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = SalaryBonusSetup::query()
            ->with(['employee:id,name', 'month:id,name', 'year:id,name'])
            ->latest();

        $this->applySearch($request, $query, ['reason', 'employee.name']);
        // no date column on this table — the range filter is deliberately absent.

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Salary Bonus List')) {
            return $file;
        }

        $data['totalAmount'] = (clone $query)->reorder()->sum('amount');
        $data['bonuses'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.hr.bonus.inc.table', $data)) {
            return $response;
        }

        return view('admin.hr.bonus.view', $data);
    }


    public function create()
    {
        $data['months'] = Month::get();
        $data['employees'] = Employee::get();
        $data['years'] = Year::orderBy('name','DESC')->get();
        return view('admin.hr.bonus.create',$data);
    }

    public function store(Request $request)
    {
        $request->validate($this->rules());

        SalaryBonusSetup::create(array_merge($this->safeInput($request), [
            'entry_id' => auth('admin')->user()->id,
            'status' => 'Active'
        ]));

        $notify[] = ['success', "Bonus successfully Added"];        
        return to_route('admin.salarybonussetup.index')->withNotify($notify);
    }

    public function show(SalaryBonusSetup $salarybonussetup)
    {
        return view('admin.hr.bonus.show', compact('salarybonussetup'));
    }

    public function edit(SalaryBonusSetup $salarybonussetup)
    {
        $data['months'] = Month::get();
        $data['employees'] = Employee::get();
        $data['years'] = Year::orderBy('name','DESC')->get();
        return view('admin.hr.bonus.edit', compact('salarybonussetup'),$data);
    }

    public function update(Request $request, SalaryBonusSetup $salarybonussetup)
    {
        $request->validate($this->rules());

        $salarybonussetup->update(array_merge($this->safeInput($request), [
            'edit_id' => auth('admin')->user()->id,
            'edit_at' => now(),
        ]));

        $notify[] = ['success', "Bonus successfully updated"];
        return to_route('admin.salarybonussetup.index')->withNotify($notify);
    }

    public function destroy(SalaryBonusSetup $salarybonussetup)
    {
        $salarybonussetup->delete();
        $notify[] = ['success', "Bonus successfully Deleted"];
        return to_route('admin.salarybonussetup.index')->withNotify($notify);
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
