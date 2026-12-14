<?php

namespace App\Http\Controllers\Admin\HR;

use App\Models\HR\Employee;
use App\Models\Setting\Year;
use Illuminate\Http\Request;
use App\Models\Setting\Month;
use App\Models\Account\Account;
use App\Models\HR\SalaryAdvance;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Models\Account\TransactionHistory;


class SalaryAdvanceController extends Controller
{
    use \App\Traits\FiltersRequestInput;

    use \App\Traits\AjaxTable;

    use \App\Traits\SyncsLedger;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL'             => null,
            'Date'           => 'date',
            'Employee'       => 'employee.name',
            'Month'          => 'month.name',
            'Year'           => 'yearname.name',
            'Payment Method' => 'paymentmethod.name',
            'Account'        => 'account.title',
            'Amount'         => fn ($s) => number_format($s->amount, 2),
            'Note'           => 'note',
            'Status'         => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = SalaryAdvance::query()
            ->with(['employee:id,name', 'month:id,name', 'yearname:id,name', 'paymentmethod:id,name', 'account:id,title'])
            ->latest();

        $this->applySearch($request, $query, ['note', 'employee.name', 'paymentmethod.name', 'account.title']);
        $this->applyDateRange($request, $query, 'date');

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Salary Advance List')) {
            return $file;
        }

        $data['totalAmount'] = (clone $query)->reorder()->sum('amount');
        $data['salaryadvances'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.hr.salaryadvances.inc.table', $data)) {
            return $response;
        }

        return view('admin.hr.salaryadvances.view', $data);
    }


    public function create()
    {
        $data['months'] = Month::get();
        $data['employees'] = Employee::get();
        $data['years'] = Year::orderBy('name','DESC')->get();
        return view('admin.hr.salaryadvances.create',$data);
    }

    public function store(Request $request)
    {
        $sheet = $this->save(new \App\Models\HR\SalaryAdvance(['entry_id' => auth('admin')->id(), 'status' => 'Paid']), $request);

        return to_route('admin.salaryadvance.index')->withNotify($this->notices('Salary Advance successfully Added', $sheet));
    }

    public function show(SalaryAdvance $salaryadvance)
    {
        return view('admin.hr.salaryadvances.show', compact('salaryAdvance'));
    }

    public function edit(SalaryAdvance $salaryadvance)
    {
        $data['months'] = Month::get();
        $data['employees'] = Employee::get();
        $data['years'] = Year::orderBy('name','DESC')->get();
        return view('admin.hr.salaryadvances.edit', compact('salaryadvance'),$data);
    }

    public function update(Request $request, SalaryAdvance $salaryadvance)
    {
        $salaryadvance->fill(['edit_id' => auth('admin')->id(), 'edit_at' => now()]);
        $sheet = $this->save($salaryadvance, $request);

        return to_route('admin.salaryadvance.index')->withNotify($this->notices('Salary Advance successfully Updated', $sheet));
    }

    public function destroy(SalaryAdvance $salaryadvance)
    {
        \Illuminate\Support\Facades\DB::transaction(function () use ($salaryadvance) {
            $this->assertMonthOpen($salaryadvance->employee_id, $salaryadvance->month_id, $salaryadvance->year_id);
            $salaryadvance->delete();
        });

        return back()->withNotify([['success', 'Salary Advance deleted successfully']]);
    }

    private function save(\App\Models\HR\SalaryAdvance $advance, Request $request)
    {
        $request->validate([
            'employee_id' => 'required|exists:employees,id',
            // Without a month the advance is never taken back from pay.
            'month_id'    => 'required|exists:months,id',
            'year_id'     => 'required|exists:years,id',
            'amount'      => 'required|numeric|gt:0',
            'date'        => ['required', 'date', new \App\Rules\OpenFinancialYear],
            'note'        => 'nullable|string|max:1000',
        ] + \App\Lib\Funds::rules($request), [], \App\Lib\Funds::names() + ['month_id' => 'salary month', 'year_id' => 'salary year']);

        return \Illuminate\Support\Facades\DB::transaction(function () use ($advance, $request) {
            if ($advance->exists && in_array($advance->status, ['Pending', 'Cancel'], true)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['amount' => 'This is an employee request. Approve or reject it under Employee Requests.']);
            }

            if ($advance->exists) {
                $this->assertMonthOpen($advance->employee_id, $advance->month_id, $advance->year_id);
            }

            $sheet = $this->assertMonthOpen($request->employee_id, $request->month_id, $request->year_id);

            $advance->fill($request->only(['employee_id', 'month_id', 'year_id', 'date', 'payment_method_id', 'account_id', 'note']) + [
                'amount' => round((float) $request->amount, 2),
                'year'   => date('Y', strtotime($request->date)),
            ])->save();

            if (!$advance->invoice_no) {
                $advance->invoice_no = 'SA0' . $advance->id;
                $advance->save();
            }

            return $sheet;
        });
    }

    /** Once a month's salary is paid, its advances are history. Returns the unpaid sheet, if any. */
    private function assertMonthOpen($employeeId, $monthId, $yearId)
    {
        $sheet = \App\Models\HR\SalaryGenerate::where('employee_id', $employeeId)
            ->where('month_id', $monthId)->where('year_id', $yearId)->first();

        if ($sheet && ($sheet->status === 'Paid' || $sheet->payments()->exists())) {
            throw \Illuminate\Validation\ValidationException::withMessages(['month_id' => 'The salary for that month has already been paid. Choose a later month.']);
        }

        return $sheet;
    }

    private function notices(string $message, $sheet): array
    {
        $notify = [['success', $message]];

        if ($sheet) {
            $notify[] = ['info', 'That month already has a salary sheet. Generate it again to take this advance into account.'];
        }

        return $notify;
    }
}
