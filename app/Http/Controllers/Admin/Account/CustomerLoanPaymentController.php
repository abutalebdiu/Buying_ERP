<?php

namespace App\Http\Controllers\Admin\Account;

use App\Models\Account\CustomerLoan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Lib\Funds;
use App\Rules\OpenFinancialYear;
use Illuminate\Validation\ValidationException;
use App\Models\Account\Account;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;
use App\Models\Account\TransactionHistory;
use App\Models\Account\CustomerLoanPayment;
use PDF;

class CustomerLoanPaymentController extends Controller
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
            'Title'          => 'customerloan.title',
            'Payment Method' => 'paymentmethod.name',
            'Account'        => 'account.title',
            'Amount'         => fn ($p) => number_format($p->amount, 2),
            'Note'           => 'note',
            'Entry User'     => 'entryuser.name',
        ];
    }

    public function index(Request $request)
    {
        $query = CustomerLoanPayment::query()
            ->with(['customerloan:id,title', 'paymentmethod:id,name', 'account:id,title', 'entryuser:id,name'])
            ->latest();

        $this->applySearch($request, $query, ['note', 'customerloan.title', 'paymentmethod.name', 'account.title']);
        // Replaces the isCurrentMonth() default, which compared against a boolean.
        $this->applyDateRange($request, $query, 'date');

        static::$pdfRecordsAs = 'customerloanpayments';

        if ($file = $this->exportResponse(
            $request, clone $query, $this->exportColumns(), 'Customer Loan Payment List', [],
            'admin.accounts.customerloanpayment.view_pdf'
        )) {
            return $file;
        }

        $data['totalAmount']          = (clone $query)->reorder()->sum('amount');
        $data['customerloanpayments'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.accounts.customerloanpayment.inc.table', $data)) {
            return $response;
        }

        return view('admin.accounts.customerloanpayment.view', $data);
    }


      public function create()
      {
            // Gate::authorize('admin.customerloanpayment.create');

            // The form picks the LOAN this payment settles; without this list the
        // select was empty and the payment was saved unlinked.
        $data['customerloans'] = CustomerLoan::latest()->get(['id', 'title']);

        return view('admin.accounts.customerloanpayment.create', $data);
      }
    public function store(Request $request)
    {
        $this->save(new CustomerLoanPayment, $request);

        $notify[] = ['success', 'Customer Loan Payment successfully Added'];
        return redirect()->back()->withNotify($notify);
    }
      public function show(CustomerLoanPayment $customerloanpayment)
      {
            // Gate::authorize('admin.customerloanpayment.show');

            return view('admin.accounts.customerloanpayment.show', compact('customerloanpayment'));
      }

      public function edit(CustomerLoanPayment $customerloanpayment)
      {
            // Gate::authorize('admin.customerloanpayment.edit');
            $data['customerloans'] = CustomerLoan::latest()->get(['id', 'title']);

        return view('admin.accounts.customerloanpayment.edit', compact('customerloanpayment'), $data);
      }

    public function update(Request $request, CustomerLoanPayment $customerloanpayment)
    {
        $this->save($customerloanpayment, $request);

        $notify[] = ['success', 'Customer Loan Payment successfully Updated'];
        return to_route('admin.customerloanpayment.index')->withNotify($notify);
    }

    public function destroy(CustomerLoanPayment $customerloanpayment)
    {
        DB::transaction(fn () => $customerloanpayment->delete());

        $notify[] = ['success', "Customer Loan Payment deleted successfully"];
        return back()->withNotify($notify);
    }

    /**
     * One path for add and edit. The repayment must name a real loan, be
     * greater than zero, and fit inside what is still outstanding on that loan
     * (its principal less every other repayment).
     */
    private function save(CustomerLoanPayment $payment, Request $request): void
    {
        $request->validate([
            'customer_loan_id' => 'required|integer|exists:customer_loans,id',
            'amount' => 'required|numeric|gt:0',
            'date'   => ['required', 'date', new OpenFinancialYear],
            'note'   => 'nullable|string|max:1000',
        ] + Funds::rules($request), [], Funds::names());

        DB::transaction(function () use ($payment, $request) {
            Account::lockForUpdate()->find($request->account_id);

            // Locking the loan serialises two repayments aimed at the same loan.
            $loan   = CustomerLoan::lockForUpdate()->findOrFail($request->customer_loan_id);
            $amount = round((float) $request->amount, 2);

            $others = (float) CustomerLoanPayment::where('customer_loan_id', $loan->id)
                ->when($payment->exists, fn ($q) => $q->where('id', '!=', $payment->id))
                ->sum('amount');
            $room = round((float) $loan->amount - $others, 2);

            if ($amount > $room) {
                throw ValidationException::withMessages(['amount' => 'Only ' . number_format(max($room, 0), 2) . ' is still outstanding on this loan.']);
            }

            $payment->fill($request->only(['customer_loan_id', 'payment_method_id', 'account_id', 'date', 'note']) + ['amount' => $amount]);

            if ($payment->exists) {
                $payment->edit_id = auth('admin')->id();
                $payment->edit_at = now();
            } else {
                $payment->entry_id = auth('admin')->id();
                $payment->status   = 'Active';
            }

            $payment->save();
        });
    }
}
