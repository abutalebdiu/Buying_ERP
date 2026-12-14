<?php

namespace App\Http\Controllers\Admin\Account;


use App\Models\User;
use Illuminate\Http\Request;
use App\Lib\PaymentLedger;
use App\Lib\SupplierBalance;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Gate;
use App\Models\Account\SupplierDuePayment;

class SupplierDuePaymentController extends Controller
{
    use \App\Traits\AjaxTable;


    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL'             => null,
            'Date'           => 'date',
            'Supplier'       => 'supplier.name',
            'Payment Method' => 'paymentmethod.name',
            'Account'        => 'account.title',
            'Amount'         => fn ($p) => number_format($p->amount, 2),
            'Note'           => 'note',
            'Entry User'     => 'entryuser.name',
        ];
    }

    public function index(Request $request)
    {
        $query = SupplierDuePayment::query()
            ->with(['supplier:id,name', 'paymentmethod:id,name', 'account:id,title', 'entryuser:id,name'])
            ->latest();

        $this->applySearch($request, $query, ['note', 'supplier.name', 'paymentmethod.name', 'account.title']);
        $this->applyDateRange($request, $query, 'date');

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Supplier Due Payment List')) {
            return $file;
        }

        $data['totalAmount']         = (clone $query)->reorder()->sum('amount');
        $data['supplierduepayments'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.accounts.supplierduepayments.inc.table', $data)) {
            return $response;
        }

        return view('admin.accounts.supplierduepayments.view', $data);
    }


    public function create()
    {
       // Gate::authorize('admin.supplierduepayment.create');
        $data['suppliers'] = User::where('type', 'supplier')->orderby('name', 'asc')->get(['id', 'company_name','name']);
        return view('admin.accounts.supplierduepayments.create', $data);
    }

    public function store(Request $request)
    {
        $this->validateForm($request);

        DB::transaction(function () use ($request) {
            $this->save(new SupplierDuePayment(['entry_id' => auth('admin')->id(), 'status' => 'Paid']), $request);
        });

        return to_route('admin.supplierduepayment.index')
            ->withNotify([['success', 'Supplier Due Payment successfully Added']]);
    }

    public function show(SupplierDuePayment $supplierduepayment)
    {
       // Gate::authorize('admin.supplierduepayment.show');
        return view('admin.accounts.supplierduepayments.show', compact('supplierduepayment'));
    }

    public function edit(SupplierDuePayment $supplierduepayment)
    {
      //  Gate::authorize('admin.supplierduepayment.edit');
        // company_name is what the list shows, so select it here too — the edit
        // form was falling back to `name` while create showed the company.
        $data['suppliers'] = User::where('type', 'supplier')->orderby('name', 'asc')->get(['id', 'company_name', 'name']);
        return view('admin.accounts.supplierduepayments.edit', compact('supplierduepayment'), $data);
    }

    public function update(Request $request, SupplierDuePayment $supplierduepayment)
    {
        $this->validateForm($request);

        DB::transaction(function () use ($request, $supplierduepayment) {
            $supplierduepayment->fill(['edit_id' => auth('admin')->id(), 'edit_at' => now()]);
            $this->save($supplierduepayment, $request);
        });

        return to_route('admin.supplierduepayment.index')
            ->withNotify([['success', 'Supplier Due Payment successfully Updated']]);
    }

    public function destroy(SupplierDuePayment $supplierduepayment)
    {
        DB::transaction(function () use ($supplierduepayment) {
            $supplier  = (int) $supplierduepayment->supplier_id;
            $uncovered = SupplierBalance::uncoveredRefunds($supplier);

            $supplierduepayment->delete();
            PaymentLedger::sync(18, $supplierduepayment->id, $supplierduepayment->tnx_no, 'debit', 0, []);
            PaymentLedger::syncAccounts([$supplierduepayment->account_id]);

            SupplierBalance::refresh($supplier);
            SupplierBalance::assertRefundsStillCovered($supplier, $uncovered);
        });

        return back()->withNotify([['success', 'Supplier Due Payment deleted successfully']]);
    }

    private function validateForm(Request $request): void
    {
        $request->validate([
            'supplier_id'       => ['required', Rule::exists('users', 'id')->where('type', 'supplier')],
            'payment_method_id' => 'required|exists:payment_methods,id',
            'account_id'        => ['required', Rule::exists('accounts', 'id')->where('payment_method_id', $request->payment_method_id)],
            'amount'            => 'required|numeric|gt:0',
            'date'              => ['required', 'date', new \App\Rules\OpenFinancialYear],
            'note'              => 'nullable|string|max:1000',
        ], [], ['supplier_id' => 'supplier', 'payment_method_id' => 'payment method', 'account_id' => 'account']);
    }

    private function save(SupplierDuePayment $payment, Request $request): void
    {
        // Locked so two submits cannot both pay the same due.
        $supplier = User::lockForUpdate()->findOrFail($request->supplier_id);
        $amount   = round((float) $request->amount, 2);

        $own = $payment->exists && (int) $payment->supplier_id === (int) $supplier->id ? (float) $payment->amount : 0;
        $due = round((float) $supplier->payable($supplier->id) + $own, 2);

        // Only an increase can over-pay; correcting downwards is always allowed.
        if ($amount > $own + 0.009 && $amount > $due + 0.009) {
            throw ValidationException::withMessages([
                'amount' => 'This pays ' . number_format($amount, 2) . ' but we only owe ' . number_format(max(0, $due), 2)
                    . '. Record any extra money as a supplier advance.',
            ]);
        }

        $previousSupplier = $payment->exists ? (int) $payment->supplier_id : (int) $supplier->id;
        $previousAccount  = $payment->account_id;
        $uncovered        = SupplierBalance::uncoveredRefunds($previousSupplier);

        $payment->fill([
            'supplier_id'       => $supplier->id,
            'payment_method_id' => $request->payment_method_id,
            'account_id'        => $request->account_id,
            'amount'            => $amount,
            'date'              => $request->date,
            'year'              => date('Y', strtotime($request->date)),
            'note'              => $request->note,
        ])->save();

        if (!$payment->tnx_no) {
            $payment->tnx_no = 'SDP000' . $payment->id;
            $payment->save();
        }

        PaymentLedger::sync(18, $payment->id, $payment->tnx_no, 'debit', $amount, [
            'date'              => $payment->date,
            'account_id'        => $payment->account_id,
            'payment_method_id' => $payment->payment_method_id,
            'client_id'         => $payment->supplier_id,
            'note'              => $payment->note,
        ]);
        PaymentLedger::syncAccounts([$previousAccount]);

        SupplierBalance::refresh((int) $supplier->id);

        if ($previousSupplier !== (int) $supplier->id) {
            SupplierBalance::refresh($previousSupplier);
        }

        SupplierBalance::assertRefundsStillCovered($previousSupplier, $uncovered);
    }
}
