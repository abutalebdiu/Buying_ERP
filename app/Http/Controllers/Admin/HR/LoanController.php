<?php

namespace App\Http\Controllers\Admin\HR;

use App\Models\HR\Loan;
use App\Models\HR\Employee;
use App\Models\Setting\Year;
use Illuminate\Http\Request;
use App\Models\Setting\Month;
use App\Models\Account\Account;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Date;
use App\Models\Account\TransactionHistory;

class LoanController extends Controller
{
    use \App\Traits\FiltersRequestInput;

    use \App\Traits\AjaxTable;

    use \App\Traits\SyncsLedger;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL'                 => null,
            'Date'               => 'date',
            'Employee'           => 'employee.name',
            'Month'              => 'month.name',
            'Year'               => 'yearname.name',
            'Payment Method'     => 'paymentmethod.name',
            'Account'            => 'account.title',
            'Amount'             => fn ($l) => number_format($l->amount, 2),
            'Interest'           => fn ($l) => number_format($l->interest, 2),
            'Total Amount'       => fn ($l) => number_format($l->total_amount, 2),
            'Monthly Settlement' => fn ($l) => number_format($l->monthly_settlement, 2),
        ];
    }

    public function index(Request $request)
    {
        $query = Loan::active()
            ->with(['employee:id,name', 'month:id,name', 'yearname:id,name', 'paymentmethod:id,name', 'account:id,title'])
            ->latest();

        $this->applySearch($request, $query, ['note', 'employee.name', 'paymentmethod.name', 'account.title']);
        $this->applyDateRange($request, $query, 'date');

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Employee Loan List')) {
            return $file;
        }

        $data['totalAmount'] = (clone $query)->reorder()->sum('total_amount');
        $data['loans'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.hr.loans.inc.table', $data)) {
            return $response;
        }

        return view('admin.hr.loans.view', $data);
    }


    public function create()
    {
        $data['months'] = Month::get();
        $data['employees'] = Employee::get();
        $data['years'] = Year::orderBy('name', 'DESC')->get();
        return view('admin.hr.loans.create', $data);
    }

    public function store(Request $request)
    {
        $this->save(new Loan(['entry_id' => auth('admin')->id(), 'status' => 'Approved']), $request);

        return to_route('admin.loan.index')->withNotify([['success', 'Loan successfully Added']]);
    }

    public function show(Loan $loan)
    {
        return view('admin.hr.loans.show', compact('loan'));
    }

    public function edit(Loan $loan)
    {
        $data['months'] = Month::get();
        $data['employees'] = Employee::get();
        $data['years'] = Year::orderBy('name', 'DESC')->get();
        return view('admin.hr.loans.edit', compact('loan'),$data);
    }

    public function update(Request $request, Loan $loan)
    {
        $loan->fill(['edit_id' => auth('admin')->id(), 'edit_at' => now()]);
        $this->save($loan, $request);

        return to_route('admin.loan.index')->withNotify([['success', 'Loan successfully Updated']]);
    }

    public function destroy(Loan $loan)
    {
        if ($this->repaid($loan) > 0) {
            return back()->withNotify([['error', 'Part of this loan has been repaid, so it cannot be deleted.']]);
        }

        \Illuminate\Support\Facades\DB::transaction(fn () => $loan->delete());

        return back()->withNotify([['success', 'Loan deleted successfully']]);
    }

    private function save(Loan $loan, Request $request): void
    {
        $request->validate([
            'employee_id'        => 'required|exists:employees,id',
            'date'               => ['required', 'date', new \App\Rules\OpenFinancialYear],
            'amount'             => 'required|numeric|gt:0',
            'interest'           => 'nullable|numeric|min:0',
            'total_amount'       => 'required|numeric|gte:amount',
            'monthly_settlement' => 'required|numeric|gt:0|lte:total_amount',
            'start_month_id'     => 'required|exists:months,id',
            'year_id'            => 'required|exists:years,id',
            'note'               => 'nullable|string|max:1000',
        ] + \App\Lib\Funds::rules($request), [], \App\Lib\Funds::names() + ['monthly_settlement' => 'monthly instalment', 'year_id' => 'start year']);

        \Illuminate\Support\Facades\DB::transaction(function () use ($loan, $request) {
            if ($loan->exists && $loan->status !== 'Approved') {
                throw \Illuminate\Validation\ValidationException::withMessages(['amount' => 'This is an employee request. Approve or reject it under Employee Requests.']);
            }

            if ($loan->exists) {
                $repaid = $this->repaid($loan);

                if ($repaid > 0 && (int) $request->employee_id !== (int) $loan->employee_id) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['employee_id' => 'Repayments exist, so the employee cannot be changed.']);
                }

                if ($request->total_amount < $repaid - 0.009) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['total_amount' => number_format($repaid, 2) . ' is already repaid. The total cannot be less than that.']);
                }
            }

            $loan->fill($request->only([
                'employee_id', 'date', 'amount', 'interest', 'total_amount', 'monthly_settlement',
                'start_month_id', 'year_id', 'payment_method_id', 'account_id', 'note',
            ]) + ['year' => date('Y', strtotime($request->date))])->save();

            if (!$loan->invoice_no) {
                $loan->invoice_no = 'LNP0' . $loan->id;
                $loan->save();
            }

            \App\Models\HR\Employee::whereKey($loan->employee_id)->update(['loan_installment' => $loan->monthly_settlement]);
        });
    }

    /** What has come back on one loan, through pay or in cash. */
    private function repaid(Loan $loan): float
    {
        $position = \App\Lib\EmployeeLoans::positions((int) $loan->employee_id)->first(fn ($p) => $p['loan']->id === $loan->id);

        return $position ? round($position['deducted'] + $position['returned'], 2) : 0.0;
    }
}
