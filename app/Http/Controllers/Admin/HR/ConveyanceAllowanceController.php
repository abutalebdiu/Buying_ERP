<?php

namespace App\Http\Controllers\Admin\HR;


use App\Models\HR\Employee;
use App\Models\Setting\Year;
use Illuminate\Http\Request;
use App\Models\Setting\Month;
use App\Http\Controllers\Controller;
use App\Models\HR\ConveyanceAllowance;

class ConveyanceAllowanceController extends Controller
{
    use \App\Traits\FiltersRequestInput;

    use \App\Traits\AjaxTable;


    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL'       => null,
            'Employee' => 'employee.name',
            'Date'     => fn ($c) => date('d-m-Y', strtotime($c->date)),
            'Month'    => 'month.name',
            'Year'     => 'yearname.name',
            'Amount'   => fn ($c) => number_format($c->amount, 2),
            'Note'     => 'note',
            'Status'   => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = ConveyanceAllowance::query()
            ->with(['employee:id,name', 'month:id,name', 'yearname:id,name'])
            ->latest();

        $this->applySearch($request, $query, ['note', 'employee.name']);
        $this->applyDateRange($request, $query, 'date');

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Conveyance Allowance List')) {
            return $file;
        }

        // A refused claim is nobody's money.
        $data['totalAmount'] = (clone $query)->reorder()->where('approval_status', '!=', 'Rejected')->sum('amount');
        $data['conveyanceallowances'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.hr.conveyanceallowances.inc.table', $data)) {
            return $response;
        }

        $data['employees'] = Employee::get();
        return view('admin.hr.conveyanceallowances.view', $data);
    }


    public function create()
    {
        $data['months'] = Month::get();
        $data['employees'] = Employee::get();
        $data['years'] = Year::orderBy('name','DESC')->get();
        return view('admin.hr.conveyanceallowances.create',$data);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        ConveyanceAllowance::create($data + [
            'year'     => date('Y', strtotime($data['date'])),
            'entry_id' => auth('admin')->id(),
            'status'   => 'Unpaid',
        ]);

        return to_route('admin.conveyanceallowance.index')->withNotify([['success', 'Conveyance Allowance successfully Added']]);
    }

    public function show(ConveyanceAllowance $conveyanceallowance)
    {
         return view('admin.hr.conveyanceallowances.show',compact('conveyanceallowance'));
    }

    public function edit(ConveyanceAllowance $conveyanceallowance)
    {
        $data['months'] = Month::get();
        $data['employees'] = Employee::get();
        $data['years'] = Year::orderBy('name','DESC')->get();
        return view('admin.hr.conveyanceallowances.edit',compact('conveyanceallowance'),$data);
    }

    public function update(Request $request, ConveyanceAllowance $conveyanceallowance)
    {
        $data = $this->validated($request);
        $paid = $conveyanceallowance->paidAmount();

        if ($paid > 0 && (int) $data['employee_id'] !== (int) $conveyanceallowance->employee_id) {
            throw \Illuminate\Validation\ValidationException::withMessages(['employee_id' => 'This allowance has been paid, so the employee cannot be changed.']);
        }

        if ($data['amount'] < $paid - 0.009) {
            throw \Illuminate\Validation\ValidationException::withMessages(['amount' => number_format($paid, 2) . ' is already paid. The amount cannot be less than that.']);
        }

        $conveyanceallowance->update($data + ['edit_id' => auth('admin')->id(), 'edit_at' => now()]);
        $conveyanceallowance->refreshStatus();

        return to_route('admin.conveyanceallowance.index')->withNotify([['success', 'Conveyance Allowance successfully Updated']]);
    }

    public function destroy(ConveyanceAllowance $conveyanceallowance)
    {
        if ($conveyanceallowance->conveyanceallowancepayment()->exists()) {
            return back()->withNotify([['error', 'This allowance has payments. Delete the payments first.']]);
        }

        $conveyanceallowance->delete();

        return back()->withNotify([['success', 'Conveyance Allowance deleted successfully']]);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'month_id'    => 'required|exists:months,id',
            'year_id'     => 'required|exists:years,id',
            'amount'      => 'required|numeric|gt:0|max:999999999',
            'date'        => ['nullable', 'date', new \App\Rules\OpenFinancialYear],
            'note'        => 'nullable|string|max:1000',
        ]);

        $data['date'] = $data['date'] ?? date('Y-m-d');

        return $data;
    }
}
