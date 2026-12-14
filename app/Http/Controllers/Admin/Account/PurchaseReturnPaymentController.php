<?php


namespace App\Http\Controllers\Admin\Account;
use Illuminate\Http\Request;
use App\Lib\PaymentLedger;
use App\Lib\PurchaseBalance;
use App\Lib\SupplierBalance;
use App\Models\Order\Purchse;
use App\Models\Order\PurchaseReturn;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Models\Account\PurchaseReturnPayment;


class PurchaseReturnPaymentController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL'                => null,
            'Supplier Name'     => 'supplier.name',
            'Purchase Order No' => 'purchasereturn.purchase.pid',
            'Payment Method'    => 'paymentmethod.name',
            'Account'           => 'account.title',
            'Amount'            => fn ($p) => number_format($p->amount, 2),
            'Date'              => 'date',
            'Entry By'          => 'entryuser.name',
        ];
    }

    public function index(Request $request)
    {
        $query = PurchaseReturnPayment::query()
            ->with([
                'supplier:id,name', 'purchasereturn.purchase:id,pid',
                'paymentmethod:id,name', 'account:id,title', 'entryuser:id,name',
            ])
            ->latest();

        $this->applySearch($request, $query, ['note', 'supplier.name', 'paymentmethod.name', 'account.title']);
        $this->applyDateRange($request, $query, 'date');

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Purchase Return Payment List')) {
            return $file;
        }

        $data['totalAmount']            = (clone $query)->reorder()->sum('amount');
        $data['purchasereturnpayments'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.accounts.purchasereturnpayments.inc.table', $data)) {
            return $response;
        }

        return view('admin.accounts.purchasereturnpayments.view', $data);
    }


    public function create()
    {
                // The form is keyed by purchase_return_id + supplier_id; it used to ask
        // for order_detail_id and buyer_account_id, neither of which this table
        // has, so the return was never linked to its payment.
        $data["suppliers"]      = \App\Models\User::where("type", "supplier")->orderBy("name")->get(["id", "company_name", "name"]);
        $data["purchasereturns"] = \App\Models\Order\PurchaseReturn::with("purchase:id,pid")->latest()->get(["id", "purchase_id", "amount"]);

        return view("admin.accounts.purchasereturnpayments.create", $data);
    }

    public function store(Request $request)
    {
        $this->validateForm($request);

        DB::transaction(function () use ($request) {
            $this->save(new PurchaseReturnPayment(['entry_id' => auth('admin')->id()]), $request);
        });

        return to_route('admin.purchasereturnpayment.index')
            ->withNotify([['success', 'Purchase Return Payment successfully Added']]);
    }

    public function show(PurchaseReturnPayment $purchasereturnpayment)
    {
         return view('admin.accounts.purchasereturnpayments.show',compact('purchasereturnpayment'));
    }

    public function edit(PurchaseReturnPayment $purchasereturnpayment)
    {
                $data["suppliers"]      = \App\Models\User::where("type", "supplier")->orderBy("name")->get(["id", "company_name", "name"]);
        $data["purchasereturns"] = \App\Models\Order\PurchaseReturn::with("purchase:id,pid")->latest()->get(["id", "purchase_id", "amount"]);

        return view("admin.accounts.purchasereturnpayments.edit", compact("purchasereturnpayment"), $data);
    }

    public function update(Request $request, PurchaseReturnPayment $purchasereturnpayment)
    {
        $this->validateForm($request);

        DB::transaction(function () use ($request, $purchasereturnpayment) {
            $purchasereturnpayment->fill(['edit_id' => auth('admin')->id(), 'edit_at' => now()]);
            $this->save($purchasereturnpayment, $request);
        });

        return to_route('admin.purchasereturnpayment.index')
            ->withNotify([['success', 'Purchase Return Payment successfully Updated']]);
    }

    public function destroy(PurchaseReturnPayment $purchasereturnpayment)
    {
        DB::transaction(function () use ($purchasereturnpayment) {
            $purchaseId = $purchasereturnpayment->purchasereturn?->purchase_id;

            $purchasereturnpayment->delete();
            PaymentLedger::sync(4, $purchasereturnpayment->id, $this->number($purchasereturnpayment), 'credit', 0, []);
            PaymentLedger::syncAccounts([$purchasereturnpayment->account_id]);

            if ($purchase = Purchse::find($purchaseId)) {
                PurchaseBalance::refresh($purchase);
            }
        });

        return back()->withNotify([['success', 'Purchase Return Payment deleted successfully']]);
    }

    /** The table has no number column; the ledger still needs one to match on. */
    private function number(PurchaseReturnPayment $payment): string
    {
        return 'PRP00' . $payment->id;
    }

    private function validateForm(Request $request): void
    {
        $request->validate([
            'purchase_return_id' => 'required|exists:purchase_returns,id',
            'supplier_id'        => 'nullable|integer',
            'payment_method_id'  => 'required|exists:payment_methods,id',
            'account_id'         => ['required', Rule::exists('accounts', 'id')->where('payment_method_id', $request->payment_method_id)],
            'amount'             => 'required|numeric|gt:0',
            'date'               => ['nullable', 'date', new \App\Rules\OpenFinancialYear],
        ], [], ['purchase_return_id' => 'purchase return', 'payment_method_id' => 'payment method', 'account_id' => 'account']);
    }

    /**
     * Money the supplier pays back. Limited by what is left unrefunded on the
     * return and by what the supplier actually owes us: a return against an
     * unpaid purchase only reduces the due.
     */
    private function save(PurchaseReturnPayment $payment, Request $request): void
    {
        $return   = PurchaseReturn::findOrFail($request->purchase_return_id);
        $purchase = Purchse::lockForUpdate()->findOrFail($return->purchase_id);

        if ($request->filled('supplier_id') && (int) $request->supplier_id !== (int) $return->supplier_id) {
            throw ValidationException::withMessages(['purchase_return_id' => 'That return belongs to a different supplier.']);
        }

        $previousPurchase = $payment->exists ? $payment->purchasereturn?->purchase_id : null;
        $amount           = round((float) $request->amount, 2);

        // This payment's own earlier figure is available again while it is edited.
        $ownOnReturn   = $payment->exists && (int) $payment->purchase_return_id === (int) $return->id ? (float) $payment->amount : 0;
        $ownOnPurchase = (int) $previousPurchase === (int) $purchase->id ? (float) $payment->amount : 0;

        $unrefunded = $return->amount - (float) $return->paidamount($return->id) + $ownOnReturn;
        $credit     = SupplierBalance::refundableCredit($purchase, $ownOnPurchase);
        $limit      = round(max(0, min($unrefunded, $credit)), 2);

        if ($amount > $limit + 0.009) {
            throw ValidationException::withMessages([
                'amount' => $limit <= 0
                    ? 'Nothing is refundable on this return: it has been set off against what we still owe, or already refunded.'
                    : 'At most ' . number_format($limit, 2) . ' can be received on this return.',
            ]);
        }

        $previousAccount = $payment->account_id;

        $payment->fill([
            'purchase_return_id' => $return->id,
            'supplier_id'        => $return->supplier_id,
            'payment_method_id'  => $request->payment_method_id,
            'account_id'         => $request->account_id,
            'amount'             => $amount,
            'date'               => $request->date ?: date('Y-m-d'),
        ])->save();

        PaymentLedger::sync(4, $payment->id, $this->number($payment), 'credit', $amount, [
            'date'              => $payment->date,
            'account_id'        => $payment->account_id,
            'payment_method_id' => $payment->payment_method_id,
            'client_id'         => $payment->supplier_id,
            'note'              => $request->note,
        ]);
        PaymentLedger::syncAccounts([$previousAccount]);

        PurchaseBalance::refresh($purchase);

        if ($previousPurchase && (int) $previousPurchase !== (int) $purchase->id && ($old = Purchse::find($previousPurchase))) {
            PurchaseBalance::refresh($old);
        }
    }
}
