<?php

namespace App\Http\Controllers\Admin\HR;

use App\Models\HR\Employee;
use App\Models\Setting\Year;
use Illuminate\Http\Request;
use App\Models\Setting\Month;
use App\Models\Account\Account;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Models\HR\SalaryPaymentHistory;
use App\Models\Account\TransactionHistory;

class SalaryPaymentHistoryController extends Controller
{
    use \App\Traits\FiltersRequestInput;

    use \App\Traits\AjaxTable;

    use \App\Traits\SyncsLedger;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL'             => null,
            'Date'           => fn ($p) => $p->date ?: $p->created_at?->format('Y-m-d'),
            'Employee'       => 'employee.name',
            'Month'          => 'salarygenerate.month.name',
            'Year'           => 'salarygenerate.year.name',
            'Payment Method' => 'paymentmethod.name',
            'Account'        => 'account.title',
            'Amount'         => fn ($p) => number_format((float) $p->amount, 2),
            'Status'         => 'status',
        ];
    }

    public function index(Request $request)
    {
        // The row reaches through salarygenerate for month and year; eager-load
        // the nested relations or each row costs its own queries.
        $query = SalaryPaymentHistory::query()
            ->with([
                'employee:id,name', 'salarygenerate.month:id,name', 'salarygenerate.year:id,name',
                'paymentmethod:id,name', 'account:id,title',
            ])
            ->latest();

        foreach (['employee_id', 'month_id', 'year_id'] as $filter) {
            if ($request->$filter) {
                $query->where($filter, $request->$filter);
            }
        }

        $this->applySearch($request, $query, ['employee.name', 'paymentmethod.name', 'account.title']);
        // Rows entered before the date column existed are dated by when they were entered.
        if ($request->start_date) {
            $query->whereRaw('COALESCE(date, DATE(created_at)) >= ?', [$request->start_date]);
        }
        if ($request->end_date) {
            $query->whereRaw('COALESCE(date, DATE(created_at)) <= ?', [$request->end_date]);
        }

        static::$pdfRecordsAs = 'histories';

        if ($file = $this->exportResponse(
            $request, clone $query, $this->exportColumns(), 'Salary Payment History', [],
            'admin.hr.salarypayments.index_pdf'
        )) {
            return $file;
        }

        $data['totalAmount'] = (clone $query)->reorder()->sum('amount');
        $data['histories']   = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.hr.salarypayments.inc.table', $data)) {
            return $response;
        }

        $data['months']    = Month::get();
        $data['years']     = Year::latest()->get();
        $data['employees'] = Employee::get();

        return view('admin.hr.salarypayments.view', $data);
    }


    public function create()
    {
        return view('admin.hr.salarypayments.create', ['sheets' => $this->openSheets()]);
    }

    public function store(Request $request)
    {
        $this->save(new SalaryPaymentHistory(['entry_id' => auth('admin')->id(), 'status' => 'Paid']), $request);

        return to_route('admin.salarypaymenthistory.index')->withNotify([['success', 'Salary Payment Added']]);
    }


    public function edit(SalaryPaymentHistory $salarypaymenthistory)
    {
        return view('admin.hr.salarypayments.edit', [
            'salarypayment' => $salarypaymenthistory,
            'sheets'        => $this->openSheets($salarypaymenthistory),
        ]);
    }

    public function update(Request $request, SalaryPaymentHistory $salarypaymenthistory)
    {
        $salarypaymenthistory->fill(['edit_id' => auth('admin')->id(), 'edit_at' => now()]);
        $this->save($salarypaymenthistory, $request);

        return to_route('admin.salarypaymenthistory.index')->withNotify([['success', 'Salary Payment Updated']]);
    }

    public function destroy(SalaryPaymentHistory $salarypaymenthistory)
    {
        \Illuminate\Support\Facades\DB::transaction(fn () => $salarypaymenthistory->delete());

        return back()->withNotify([['success', 'Salary payment deleted successfully']]);
    }

    private function save(SalaryPaymentHistory $payment, Request $request): void
    {
        $request->validate([
            'salary_generate_id' => 'required|exists:salary_generates,id',
            'amount'             => 'required|numeric|gt:0',
            'date'               => ['required', 'date', new \App\Rules\OpenFinancialYear],
            'note'               => 'nullable|string|max:1000',
        ] + \App\Lib\Funds::rules($request), [], \App\Lib\Funds::names() + ['salary_generate_id' => 'salary sheet']);

        \Illuminate\Support\Facades\DB::transaction(function () use ($payment, $request) {
            $sheet = \App\Models\HR\SalaryGenerate::lockForUpdate()->findOrFail($request->salary_generate_id);

            if ($sheet->status === 'Canceled') {
                throw \Illuminate\Validation\ValidationException::withMessages(['salary_generate_id' => 'This salary sheet is cancelled.']);
            }

            $due = round($sheet->payable_amount - $sheet->paidAmount($payment->id), 2);

            if ($request->amount > $due + 0.009) {
                throw \Illuminate\Validation\ValidationException::withMessages(['amount' => 'Only ' . number_format(max(0, $due), 2) . ' is left to pay on this salary.']);
            }

            $previous = $payment->salary_generate_id;

            $payment->fill([
                'salary_generate_id' => $sheet->id,
                'employee_id'        => $sheet->employee_id,
                'amount'             => round((float) $request->amount, 2),
                'date'               => $request->date,
                'payment_method_id'  => $request->payment_method_id,
                'account_id'         => $request->account_id,
            ])->save();

            if (!$payment->invoice_no) {
                $payment->invoice_no = 'SP0' . $payment->id;
                $payment->save();
            }

            if ($previous && (int) $previous !== (int) $sheet->id) {
                \App\Models\HR\SalaryGenerate::find($previous)?->refreshStatus();
            }
        });
    }

    /** Salary sheets with something left to pay, plus the one being edited. */
    private function openSheets(?SalaryPaymentHistory $editing = null)
    {
        return \App\Models\HR\SalaryGenerate::with('employee:id,name,emp_id', 'month:id,name', 'year:id,name')
            ->where('status', '!=', 'Canceled')->latest()->get()
            ->each(fn ($s) => $s->left = round($s->payable_amount - $s->paidAmount($editing?->id), 2))
            ->filter(fn ($s) => $s->left > 0.009 || $s->id === $editing?->salary_generate_id)
            ->values();
    }
}
