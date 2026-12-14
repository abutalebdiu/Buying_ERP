<?php

namespace App\Http\Controllers\Admin\HR;


use App\Models\HR\Employee;
use Illuminate\Http\Request;
use App\Models\Setting\Month;
use App\Models\Account\Account;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Models\HR\ConveyanceAllowance;
use App\Models\Account\TransactionHistory;
use App\Models\HR\ConveyanceAllowancePayment;

class ConveyanceAllowancePaymentController extends Controller
{
    use \App\Traits\FiltersRequestInput;

    use \App\Traits\AjaxTable;

    use \App\Traits\SyncsLedger;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL'             => null,
            'Employee'       => 'employee.name',
            'Month'          => 'month.name',
            'Payment Method' => 'paymentmethod.name',
            'Account'        => 'account.title',
            'Amount'         => fn ($p) => number_format($p->amount, 2),
            'Note'           => 'note',
            'Status'         => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = ConveyanceAllowancePayment::query()
            ->with(['employee:id,name', 'month:id,name', 'paymentmethod:id,name', 'account:id,title', 'conveyanceallowance.yearname:id,name'])
            ->latest();

        $this->applySearch($request, $query, ['note', 'employee.name', 'paymentmethod.name', 'account.title']);
        $this->applyDateRange($request, $query, 'date');

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Conveyance Allowance Payment List')) {
            return $file;
        }

        $data['totalAmount'] = (clone $query)->reorder()->sum('amount');
        $data['conveyanceallowancepayments'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.hr.conveyanceallowancepayments.inc.table', $data)) {
            return $response;
        }

        $data['months']    = Month::get();
        $data['employees'] = Employee::get();
        return view('admin.hr.conveyanceallowancepayments.view', $data);
    }


    public function create()
    {
        return view('admin.hr.conveyanceallowancepayments.create', ['allowances' => $this->openAllowances()]);
    }

    public function store(Request $request)
    {
        $this->save(new ConveyanceAllowancePayment(['entry_id' => auth('admin')->id(), 'status' => 'Paid']), $request);

        return to_route('admin.conveyanceallowancepayment.index')->withNotify([['success', 'Payment successfully Added']]);
    }


    public function edit(ConveyanceAllowancePayment $conveyanceallowancepayment)
    {
        return view('admin.hr.conveyanceallowancepayments.edit', [
            'conveyanceallowancepayment' => $conveyanceallowancepayment,
            'allowances'                 => $this->openAllowances($conveyanceallowancepayment),
        ]);
    }

    public function update(Request $request, ConveyanceAllowancePayment $conveyanceallowancepayment)
    {
        $conveyanceallowancepayment->fill(['edit_id' => auth('admin')->id(), 'edit_at' => now()]);
        $this->save($conveyanceallowancepayment, $request);

        return to_route('admin.conveyanceallowancepayment.index')->withNotify([['success', 'Payment successfully Updated']]);
    }

    public function destroy(ConveyanceAllowancePayment $conveyanceallowancepayment)
    {
        \Illuminate\Support\Facades\DB::transaction(fn () => $conveyanceallowancepayment->delete());

        return back()->withNotify([['success', 'Conveyance Allowance Payment deleted successfully']]);
    }

    private function save(ConveyanceAllowancePayment $payment, Request $request): void
    {
        $request->validate([
            'conveyance_allowance_id' => 'required|exists:conveyance_allowances,id',
            'amount'                  => 'required|numeric|gt:0',
            'date'                    => ['required', 'date', new \App\Rules\OpenFinancialYear],
            'note'                    => 'nullable|string|max:1000',
        ] + \App\Lib\Funds::rules($request), [], \App\Lib\Funds::names() + ['conveyance_allowance_id' => 'allowance']);

        \Illuminate\Support\Facades\DB::transaction(function () use ($payment, $request) {
            $allowance = ConveyanceAllowance::lockForUpdate()->findOrFail($request->conveyance_allowance_id);
            if (($allowance->approval_status ?? 'Approved') !== 'Approved') {
                throw \Illuminate\Validation\ValidationException::withMessages(['conveyance_allowance_id' => 'This claim has not been approved.']);
            }

            $due       = round($allowance->amount - $allowance->paidAmount($payment->id), 2);

            if ($request->amount > $due + 0.009) {
                throw \Illuminate\Validation\ValidationException::withMessages(['amount' => 'Only ' . number_format(max(0, $due), 2) . ' is left to pay on this allowance.']);
            }

            $previous = $payment->conveyance_allowance_id;

            // Who and which month come from the allowance, never from the form.
            $payment->fill([
                'conveyance_allowance_id' => $allowance->id,
                'employee_id'             => $allowance->employee_id,
                'month_id'                => $allowance->month_id,
                'amount'                  => round((float) $request->amount, 2),
                'date'                    => $request->date,
                'year'                    => date('Y', strtotime($request->date)),
                'payment_method_id'       => $request->payment_method_id,
                'account_id'              => $request->account_id,
                'note'                    => $request->note,
            ])->save();

            if (!$payment->tnx_no) {
                $payment->tnx_no = 'CAP00' . $payment->id;
                $payment->save();
            }

            if ($previous && (int) $previous !== (int) $allowance->id) {
                ConveyanceAllowance::find($previous)?->refreshStatus();
            }
        });
    }

    /** Allowances with something left to pay, plus the one being edited. */
    private function openAllowances(?ConveyanceAllowancePayment $editing = null)
    {
        return ConveyanceAllowance::with('employee:id,name,emp_id', 'month:id,name', 'yearname:id,name')
            ->where('status', '!=', 'Pending')->latest()->get()
            ->each(fn ($a) => $a->left = round($a->amount - $a->paidAmount($editing?->id), 2))
            ->filter(fn ($a) => $a->left > 0.009 || $a->id === $editing?->conveyance_allowance_id)
            ->values();
    }
}
