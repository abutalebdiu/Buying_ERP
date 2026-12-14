<?php

namespace App\Http\Controllers\Admin\Account;

use Illuminate\Http\Request;
use App\Models\Order\Purchse;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Models\Account\OrderSupplierPayment;
use App\Lib\PaymentLedger;
use App\Lib\PurchaseBalance;
use App\Lib\SupplierBalance;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Payments against one purchase. Mirrors OrderPaymentController on the sales side. */
class OrderSupplierPaymentController extends Controller
{
    use \App\Traits\AjaxTable;

    use \App\Traits\RecordsTaxDeduction;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL'             => null,
            'No'             => 'tnx_no',
            'Supplier Name'  => 'supplier.name',
            'Order No'       => 'purchase.pid',
            'Advance Amount' => fn ($p) => number_format($p->advance_amount, 2),
            'Amount'         => fn ($p) => number_format($p->amount, 2),
            'Less Amount'    => fn ($p) => number_format($p->less_amount, 2),
            'Payment Method' => 'paymentmethod.name',
            'Mother Account' => 'account.title',
            'Note'           => 'note',
            'Date'           => 'date',
            'Entry User'     => 'entryuser.name',
            'Status'         => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = OrderSupplierPayment::active()
            ->with([
                'supplier:id,name', 'purchase:id,pid',
                'paymentmethod:id,name', 'account:id,title', 'entryuser:id,name',
            ])
            ->latest();

        $this->applySearch($request, $query, ['tnx_no', 'note', 'supplier.name', 'purchase.pid']);
        $this->applyDateRange($request, $query, 'date');

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Order Supplier Payment List')) {
            return $file;
        }

        $data['totals'] = (clone $query)->reorder()->selectRaw(
            'COALESCE(SUM(advance_amount), 0) AS advance_amount,'
            .' COALESCE(SUM(amount), 0) AS amount,'
            .' COALESCE(SUM(less_amount), 0) AS less_amount'
        )->first();

        $data['ordersupplierpayments'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.accounts.ordersupplierpayments.inc.table', $data)) {
            return $response;
        }

        return view('admin.accounts.ordersupplierpayments.view', $data);
    }

    public function create(Request $request)
    {
        // A payment belongs to a purchase, so one has to be chosen first.
        if (!$request->purchase_id) {
            return to_route('admin.purchase.index')
                ->withNotify([['info', 'Open a purchase to record a payment against it.']]);
        }

        $purchase = Purchse::findOrFail($request->purchase_id);

        return view('admin.accounts.ordersupplierpayments.create', [
            'purchase' => $purchase,
            'figures'  => PurchaseBalance::figures($purchase),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'purchase_id'  => 'required|exists:purchses,id',
            'payment_type' => 'required|in:Account,Advanced,Both',
            'amount'       => 'nullable|numeric|min:0',
            'date'         => ['nullable', 'date', new \App\Rules\OpenFinancialYear],
            'note'         => 'nullable|string|max:1000',
        ] + $this->deductionRules());

        $type = $request->payment_type;
        $cash = $type === 'Advanced' ? 0.0 : round((float) $request->amount, 2);

        if ($cash > 0) {
            $this->validateAccount($request);
        }

        DB::transaction(function () use ($request, $type, $cash) {
            // Locked so two submits cannot both settle the same due.
            $purchase = Purchse::lockForUpdate()->findOrFail($request->purchase_id);
            $due      = PurchaseBalance::figures($purchase)['due'];
            $less     = $this->deductionColumns($request)['less_amount'];

            $this->checkDeductions($request, $purchase);
            $this->checkAgainstDue($cash + $less, $due);

            $advance = 0.0;

            // The advance fills whatever cash and deductions leave open — never more.
            if ($type !== 'Account') {
                $balance = (float) $purchase->supplier?->supplieradvancebalance($purchase->supplier_id);
                $advance = round(max(0, min($balance, $due - $cash - $less)), 2);

                if ($type === 'Advanced' && $advance <= 0) {
                    throw ValidationException::withMessages([
                        'payment_type' => $balance <= 0
                            ? 'There is no advance balance with this supplier.'
                            : 'Nothing is left to settle from the advance.',
                    ]);
                }
            }

            if ($cash + $advance + $less <= 0) {
                throw ValidationException::withMessages(['amount' => 'Enter an amount to pay.']);
            }

            $payment = OrderSupplierPayment::create(array_merge($this->deductionColumns($request), [
                'purchase_id'       => $purchase->id,
                'supplier_id'       => $purchase->supplier_id,
                'payment_method_id' => $cash > 0 ? $request->payment_method_id : null,
                'account_id'        => $cash > 0 ? $request->account_id : null,
                'advance_amount'    => $advance,
                'amount'            => $cash,
                'total_amount'      => round($cash + $advance, 2),
                'date'              => $request->date ?: date('Y-m-d'),
                'note'              => $request->note,
                'entry_id'          => auth('admin')->id(),
                'status'            => 'Paid',
                'payment_type'      => $type,
            ]));

            $payment->tnx_no = 'SP000' . $payment->id;
            $payment->save();

            $this->record($request, $payment);
            PurchaseBalance::refresh($purchase);
        });

        return to_route('admin.purchase.show', $request->purchase_id)
            ->withNotify([['success', 'Supplier Payment successfully Added']]);
    }

    public function edit(OrderSupplierPayment $ordersupplierpayment)
    {
        return view('admin.accounts.ordersupplierpayments.edit', compact('ordersupplierpayment'));
    }

    public function update(Request $request, OrderSupplierPayment $ordersupplierpayment)
    {
        $request->validate([
            'amount' => 'required|numeric|min:0',
            'date'   => ['nullable', 'date', new \App\Rules\OpenFinancialYear],
            'note'   => 'nullable|string|max:1000',
        ] + $this->deductionRules());

        $cash = round((float) $request->amount, 2);

        if ($cash > 0) {
            $this->validateAccount($request);
        }

        DB::transaction(function () use ($request, $ordersupplierpayment, $cash) {
            // Supplier and purchase are not re-pointed on an edit.
            $purchase  = Purchse::lockForUpdate()->findOrFail($ordersupplierpayment->purchase_id);
            $uncovered = SupplierBalance::uncoveredRefunds((int) $purchase->supplier_id);
            $less      = $this->deductionColumns($request)['less_amount'];
            $advance   = (float) $ordersupplierpayment->advance_amount;
            $own       = $ordersupplierpayment->amount + $ordersupplierpayment->less_amount + $advance;

            $this->checkDeductions($request, $purchase, $ordersupplierpayment->id);

            // Only an increase can over-pay; correcting downwards is always allowed.
            if ($cash + $less + $advance > $own + 0.009) {
                $this->checkAgainstDue($cash + $less + $advance, PurchaseBalance::figures($purchase)['due'] + $own);
            }

            $ordersupplierpayment->update(array_merge($this->deductionColumns($request), [
                'amount'            => $cash,
                'total_amount'      => round($cash + $advance, 2),
                'date'              => $request->date ?: $ordersupplierpayment->date,
                'note'              => $request->note,
                'payment_method_id' => $cash > 0 ? $request->payment_method_id : null,
                'account_id'        => $cash > 0 ? $request->account_id : null,
                'edit_id'           => auth('admin')->id(),
                'edit_at'           => now(),
            ]));

            $this->record($request, $ordersupplierpayment);
            PurchaseBalance::refresh($purchase);
            SupplierBalance::assertRefundsStillCovered((int) $purchase->supplier_id, $uncovered);
        });

        return to_route('admin.ordersupplierpayment.index')
            ->withNotify([['success', 'Supplier Payment successfully Updated']]);
    }

    public function destroy(OrderSupplierPayment $ordersupplierpayment)
    {
        DB::transaction(function () use ($ordersupplierpayment) {
            $purchase  = Purchse::lockForUpdate()->find($ordersupplierpayment->purchase_id);
            $uncovered = $purchase ? SupplierBalance::uncoveredRefunds((int) $purchase->supplier_id) : [];

            $this->clearTaxDeductions('order_supplier_payments', $ordersupplierpayment->id);
            $ordersupplierpayment->delete();

            PaymentLedger::sync(3, $ordersupplierpayment->id, $ordersupplierpayment->tnx_no, 'debit', 0, []);
            PaymentLedger::syncAccounts([$ordersupplierpayment->account_id]);

            if ($purchase) {
                PurchaseBalance::refresh($purchase);
                SupplierBalance::assertRefundsStillCovered((int) $purchase->supplier_id, $uncovered);
            }
        });

        return back()->withNotify([['success', 'Supplier Payment deleted successfully']]);
    }

    private function deductionRules(): array
    {
        return [
            'vat_deducted_amount' => 'nullable|numeric|min:0',
            'ait_deducted_amount' => 'nullable|numeric|min:0',
            'other_less_amount'   => 'nullable|numeric|min:0',
            'vat_challan_no'      => 'nullable|string|max:100',
            'ait_challan_no'      => 'nullable|string|max:100',
        ];
    }

    private function validateAccount(Request $request): void
    {
        $request->validate([
            'payment_method_id' => 'required|exists:payment_methods,id',
            'account_id'        => ['required', Rule::exists('accounts', 'id')->where('payment_method_id', $request->payment_method_id)],
        ], [], ['payment_method_id' => 'payment method', 'account_id' => 'account']);
    }

    /** Across all payments, no more tax is withheld than the purchase carries. */
    private function checkDeductions(Request $request, Purchse $purchase, int $ignore = 0): void
    {
        $others = OrderSupplierPayment::where('purchase_id', $purchase->id)->where('id', '!=', $ignore);

        $tooMuch = $this->deductionExceedsDocument(
            $request,
            (float) $purchase->vat - (float) (clone $others)->sum('vat_deducted_amount'),
            (float) $purchase->ait - (float) (clone $others)->sum('ait_deducted_amount'),
        );

        if ($tooMuch) {
            throw ValidationException::withMessages(['vat_deducted_amount' => $tooMuch]);
        }
    }

    private function checkAgainstDue(float $settling, float $due): void
    {
        if ($settling > $due + 0.009) {
            throw ValidationException::withMessages([
                'amount' => 'This pays ' . number_format($settling, 2) . ' but only ' . number_format(max(0, $due), 2)
                    . ' is due on the purchase. Record any extra money as a supplier advance.',
            ]);
        }
    }

    /** The bank ledger, the account balance and the tax payable accounts. */
    private function record(Request $request, OrderSupplierPayment $payment): void
    {
        PaymentLedger::sync(3, $payment->id, $payment->tnx_no, 'debit', (float) $payment->amount, [
            'date'              => $payment->date,
            'account_id'        => $payment->account_id,
            'payment_method_id' => $payment->payment_method_id,
            'client_id'         => $payment->supplier_id,
            'note'              => $payment->note,
            'advance_amount'    => $payment->advance_amount,
        ]);

        // VAT/AIT we withheld while paying: settles the bill, never leaves the
        // bank, and sits in a payable account until deposited.
        $this->syncTaxDeductions(
            $request,
            'purchase',
            'order_supplier_payments',
            $payment->id,
            $payment->purchase_id,
            $payment->supplier_id,
            $payment->date
        );
    }
}
