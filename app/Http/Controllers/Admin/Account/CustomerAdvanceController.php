<?php

namespace App\Http\Controllers\Admin\Account;


use App\Models\User;
use Illuminate\Http\Request;
use App\Lib\PaymentLedger;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Models\Account\CustomerAdvance;

class CustomerAdvanceController extends Controller
{
    use \App\Traits\AjaxTable;


    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL'             => null,
            'Customer'       => 'customer.name',
            'Payment Method' => 'paymentmethod.name',
            'Account'        => 'account.title',
            'Amount'         => fn ($a) => number_format($a->amount, 2),
            'Date'           => 'date',
            'Note'           => 'note',
            'Entry User'     => 'entryuser.name',
        ];
    }

    public function index(Request $request)
    {
        $query = CustomerAdvance::query()
            ->with(['customer:id,name', 'paymentmethod:id,name', 'account:id,title', 'entryuser:id,name'])
            ->latest();

        $this->applySearch($request, $query, ['note', 'customer.name', 'paymentmethod.name', 'account.title']);
        $this->applyDateRange($request, $query, 'date');

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Customer Advance List')) {
            return $file;
        }

        $data['totalAmount']      = (clone $query)->reorder()->sum('amount');
        $data['customeradvances'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.accounts.customeradvances.inc.table', $data)) {
            return $response;
        }

        return view('admin.accounts.customeradvances.view', $data);
    }

    public function create()
    {
        $data['customers'] =  User::where('type', 'customer')->get(['id', 'name']);
        return view('admin.accounts.customeradvances.create',$data);
    }

    public function store(Request $request)
    {
        $this->validateForm($request);

        DB::transaction(function () use ($request) {
            $this->save(new CustomerAdvance(['entry_id' => auth('admin')->id(), 'status' => 'Active']), $request);
        });

        return to_route('admin.customeradvance.index')
            ->withNotify([['success', 'Customer Advance successfully Added']]);
    }

    public function show(CustomerAdvance $customerAdvance)
    {
         return view('admin.accounts.customeradvances.show',compact('customerAdvance'));
    }

    public function edit(CustomerAdvance $customeradvance)
    {
        $data['customers'] =  User::where('type', 'customer')->get(['id', 'name']);
        return view('admin.accounts.customeradvances.edit',compact('customeradvance'),$data);
    }

    public function update(Request $request, CustomerAdvance $customeradvance)
    {
        $this->validateForm($request);

        DB::transaction(function () use ($request, $customeradvance) {
            $customeradvance->fill(['edit_id' => auth('admin')->id(), 'edit_at' => now()]);
            $this->save($customeradvance, $request);
        });

        return to_route('admin.customeradvance.index')
            ->withNotify([['success', 'Customer Advance successfully Updated']]);
    }

    public function destroy(CustomerAdvance $customeradvance)
    {
        DB::transaction(function () use ($customeradvance) {
            $customer = (int) $customeradvance->customer_id;
            User::lockForUpdate()->find($customer);

            $customeradvance->delete();
            $this->assertNotOverdrawn($customer);

            PaymentLedger::sync(15, $customeradvance->id, $customeradvance->tnx_no, 'credit', 0, []);
            PaymentLedger::syncAccounts([$customeradvance->account_id]);
        });

        return back()->withNotify([['success', 'Customer Advance deleted successfully']]);
    }

    private function validateForm(Request $request): void
    {
        $request->validate([
            'customer_id'       => ['required', Rule::exists('users', 'id')->where('type', 'customer')],
            'payment_method_id' => 'required|exists:payment_methods,id',
            'account_id'        => ['required', Rule::exists('accounts', 'id')->where('payment_method_id', $request->payment_method_id)],
            'date'              => ['required', 'date', new \App\Rules\OpenFinancialYear],
            'amount'            => 'required|numeric|gt:0|max:999999999',
            'note'              => 'nullable|string|max:1000',
        ], [], ['customer_id' => 'customer', 'payment_method_id' => 'payment method', 'account_id' => 'account']);
    }

    private function save(CustomerAdvance $advance, Request $request): void
    {
        $customer = User::lockForUpdate()->findOrFail($request->customer_id);

        $previousCustomer = $advance->exists ? (int) $advance->customer_id : (int) $customer->id;
        $previousAccount  = $advance->account_id;

        $advance->fill([
            'customer_id'       => $customer->id,
            'payment_method_id' => $request->payment_method_id,
            'account_id'        => $request->account_id,
            'amount'            => round((float) $request->amount, 2),
            'date'              => $request->date,
            'year'              => date('Y', strtotime($request->date)),
            'note'              => $request->note,
        ])->save();

        if (!$advance->tnx_no) {
            $advance->tnx_no = 'CAA000' . $advance->id;
            $advance->save();
        }

        // Money already adjusted against orders cannot be taken away again.
        $this->assertNotOverdrawn($previousCustomer);

        PaymentLedger::sync(15, $advance->id, $advance->tnx_no, 'credit', (float) $advance->amount, [
            'date'              => $advance->date,
            'account_id'        => $advance->account_id,
            'payment_method_id' => $advance->payment_method_id,
            'client_id'         => $advance->customer_id,
            'note'              => $advance->note,
        ]);
        PaymentLedger::syncAccounts([$previousAccount]);
    }

    private function assertNotOverdrawn(int $customerId): void
    {
        $balance = (float) User::find($customerId)?->customeradvancebalance($customerId);

        if ($balance < -0.009) {
            throw ValidationException::withMessages([
                'amount' => number_format(-$balance, 2) . ' of this advance is already adjusted against orders. '
                    . 'Remove or reduce those payments first.',
            ]);
        }
    }
}
