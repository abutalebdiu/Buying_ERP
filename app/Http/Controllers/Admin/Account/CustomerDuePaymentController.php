<?php

namespace App\Http\Controllers\Admin\Account;

use PDF;
use Carbon\Carbon;
use App\Models\User;
use Illuminate\Http\Request;
use App\Lib\CustomerBalance;
use App\Lib\PaymentLedger;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Gate;
use Maatwebsite\Excel\Facades\Excel;
use App\Models\Account\CustomerDuePayment;


class CustomerDuePaymentController extends Controller
{
    use \App\Traits\AjaxTable;


    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL'             => null,
            'Date'           => 'date',
            'Customer'       => 'customer.name',
            'Payment Method' => 'paymentmethod.name',
            'Account'        => 'account.title',
            'Amount'         => fn ($p) => number_format($p->amount, 2),
            'Less Amount'    => fn ($p) => number_format($p->less_amount, 2),
            'Total Amount'   => fn ($p) => number_format($p->total_amount, 2),
            'Note'           => 'note',
            'Entry User'     => 'entryuser.name',
        ];
    }

    public function index(Request $request)
    {
        $query = CustomerDuePayment::query()
            ->with(['customer:id,name', 'paymentmethod:id,name', 'account:id,title', 'entryuser:id,name'])
            ->latest();

        if ($request->customer_id) {
            $query->where('customer_id', $request->customer_id);
        }

        $this->applySearch($request, $query, ['note', 'customer.name', 'paymentmethod.name', 'account.title']);
        $this->applyDateRange($request, $query, 'date');

        // Keeps this listing's own PDF layout; the Excel sheet comes from the
        // shared column map. Both run the same filtered query.
        static::$pdfRecordsAs = 'customerduepayments';

        if ($file = $this->exportResponse(
            $request, clone $query, $this->exportColumns(), 'Customer Due Payment List', [],
            'admin.accounts.customerduepayments.customer_due_payment_pdf'
        )) {
            return $file;
        }

        $data['totalAmount']         = (clone $query)->reorder()->sum('total_amount');
        $data['customerduepayments'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.accounts.customerduepayments.inc.table', $data)) {
            return $response;
        }

        $data['customers'] = User::where('type', 'customer')->orderby('name', 'asc')->get(['id', 'name']);

        return view('admin.accounts.customerduepayments.view', $data);
    }


    public function create()
    {
      //  Gate::authorize('admin.customerduepayment.create');

        $data['customers'] = User::where('type', 'customer')->orderby('name', 'asc')->get(['id', 'name']);
        return view('admin.accounts.customerduepayments.create', $data);
    }

    public function store(Request $request)
    {
        $this->validateForm($request);

        DB::transaction(function () use ($request) {
            $this->save(new CustomerDuePayment(['entry_id' => auth('admin')->id(), 'status' => 'Paid']), $request);
        });

        return to_route('admin.customerduepayment.index')
            ->withNotify([['success', 'Customer Due Payment successfully Added']]);
    }

    public function show(CustomerDuePayment $customerduepayment)
    {
       // Gate::authorize('admin.customerduepayment.show');

        return view('admin.accounts.customerduepayments.show', compact('customerduepayment'));
    }

    public function edit(CustomerDuePayment $customerduepayment)
    {
      //  Gate::authorize('admin.customerduepayment.edit');
        $data['customers'] = User::where('type', 'customer')->orderby('name', 'asc')->get(['id', 'name']);
        return view('admin.accounts.customerduepayments.edit', compact('customerduepayment'), $data);
    }

    public function update(Request $request, CustomerDuePayment $customerduepayment)
    {
        $this->validateForm($request);

        DB::transaction(function () use ($request, $customerduepayment) {
            $customerduepayment->fill(['edit_id' => auth('admin')->id(), 'edit_at' => now()]);
            $this->save($customerduepayment, $request);
        });

        return to_route('admin.customerduepayment.index')
            ->withNotify([['success', 'Customer Due Payment successfully Updated']]);
    }

    public function destroy(CustomerDuePayment $customerduepayment)
    {
        DB::transaction(function () use ($customerduepayment) {
            $customer  = (int) $customerduepayment->customer_id;
            $uncovered = CustomerBalance::uncoveredRefunds($customer);

            $customerduepayment->delete();
            PaymentLedger::sync(17, $customerduepayment->id, $customerduepayment->tnx_no, 'credit', 0, []);
            PaymentLedger::syncAccounts([$customerduepayment->account_id]);

            CustomerBalance::refresh($customer);
            CustomerBalance::assertRefundsStillCovered($customer, $uncovered);
        });

        return back()->withNotify([['success', 'Customer Due Payment deleted successfully']]);
    }

    private function validateForm(Request $request): void
    {
        $request->validate([
            'customer_id'       => ['required', Rule::exists('users', 'id')->where('type', 'customer')],
            'payment_method_id' => 'required|exists:payment_methods,id',
            'account_id'        => ['required', Rule::exists('accounts', 'id')->where('payment_method_id', $request->payment_method_id)],
            'amount'            => 'required|numeric|min:0',
            'less_amount'       => 'nullable|numeric|min:0',
            'date'              => ['required', 'date', new \App\Rules\OpenFinancialYear],
            'note'              => 'nullable|string|max:1000',
        ], [], ['customer_id' => 'customer', 'payment_method_id' => 'payment method', 'account_id' => 'account']);
    }

    /**
     * `amount` is the cash received, `less_amount` what is forgiven or deducted;
     * the customer's due falls by both (`total_amount`).
     */
    private function save(CustomerDuePayment $payment, Request $request): void
    {
        // Locked so two submits cannot both collect the same due.
        $customer = User::lockForUpdate()->findOrFail($request->customer_id);

        $cash  = round((float) $request->amount, 2);
        $less  = round((float) $request->less_amount, 2);
        $total = round($cash + $less, 2);

        if ($total <= 0) {
            throw ValidationException::withMessages(['amount' => 'Enter an amount to receive.']);
        }

        $sameCustomer = $payment->exists && (int) $payment->customer_id === (int) $customer->id;
        $own          = $sameCustomer ? (float) $payment->total_amount : 0;
        $due          = round((float) $customer->receivable($customer->id) + $own, 2);

        // Only an increase can over-collect; correcting downwards is always allowed.
        if ($total > $own + 0.009 && $total > $due + 0.009) {
            throw ValidationException::withMessages([
                'amount' => 'This settles ' . number_format($total, 2) . ' but the customer only owes ' . number_format(max(0, $due), 2)
                    . '. Record any extra money as a customer advance.',
            ]);
        }

        $previousCustomer = $payment->exists ? (int) $payment->customer_id : (int) $customer->id;
        $previousAccount  = $payment->account_id;
        $uncovered        = CustomerBalance::uncoveredRefunds($previousCustomer);

        $payment->fill([
            'customer_id'       => $customer->id,
            'payment_method_id' => $request->payment_method_id,
            'account_id'        => $request->account_id,
            'amount'            => $cash,
            'less_amount'       => $less,
            'total_amount'      => $total,
            'date'              => $request->date,
            'year'              => date('Y', strtotime($request->date)),
            'note'              => $request->note,
        ])->save();

        if (!$payment->tnx_no) {
            $payment->tnx_no = 'CDAR000' . $payment->id;
            $payment->save();
        }

        PaymentLedger::sync(17, $payment->id, $payment->tnx_no, 'credit', $cash, [
            'date'              => $payment->date,
            'account_id'        => $payment->account_id,
            'payment_method_id' => $payment->payment_method_id,
            'client_id'         => $payment->customer_id,
            'note'              => $payment->note,
        ]);
        PaymentLedger::syncAccounts([$previousAccount]);

        CustomerBalance::refresh((int) $customer->id);

        if ($previousCustomer !== (int) $customer->id) {
            CustomerBalance::refresh($previousCustomer);
        }

        CustomerBalance::assertRefundsStillCovered($previousCustomer, $uncovered);
    }
}
