<?php

namespace App\Http\Controllers\Admin\Account;

use App\Models\User;
use App\Lib\CustomerBalance;
use App\Lib\OrderBalance;
use App\Lib\OrderSummary;
use App\Lib\PaymentLedger;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Models\Order\Order;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use App\Exports\OrderPaymentExport;
use App\Http\Controllers\Controller;
use App\Models\Account\OrderPayment;
use Maatwebsite\Excel\Facades\Excel;
use App\Models\Account\CustomerAdvance;

class OrderPaymentController extends Controller
{
    use \App\Traits\AjaxTable;

    use \App\Traits\RecordsTaxDeduction;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL'             => null,
            'Tnx No'         => 'tnx_no',
            'Customer Name'  => 'customer.company_name',
            'Order No'       => 'order.oid',
            'Advance Amount' => fn ($p) => number_format($p->advance_amount, 2),
            'Amount'         => fn ($p) => number_format($p->amount, 2),
            'VAT Deducted'   => fn ($p) => number_format($p->vat_deducted_amount, 2),
            'AIT Deducted'   => fn ($p) => number_format($p->ait_deducted_amount, 2),
            'Less Amount'    => fn ($p) => number_format($p->less_amount, 2),
            'Total Amount'   => fn ($p) => number_format($p->total_amount, 2),
            'Payment Method' => 'paymentmethod.name',
            'Account'        => 'account.title',
            'Date'           => 'date',
            'Note'           => 'note',
            'Entry By'       => 'entryuser.name',
            'Status'         => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = OrderPayment::query()
            ->with([
                'customer:id,company_name', 'order:id,oid',
                'paymentmethod:id,name', 'account:id,title', 'entryuser:id,name',
            ])
            ->latest();

        if ($request->customer_id) {
            $query->where('customer_id', $request->customer_id);
        }

        $this->applySearch($request, $query, ['tnx_no', 'note', 'customer.company_name', 'order.oid']);
        $this->applyDateRange($request, $query, 'date');

        static::$pdfRecordsAs = 'orderpayments';

        if ($file = $this->exportResponse(
            $request, clone $query, $this->exportColumns(), 'Order Payment List', [],
            'admin.accounts.orderpayments.orderpayment_pdf'
        )) {
            return $file;
        }

        // The footer shows four figures, one under each Payment History column.
        // One aggregate covers all four, and it is the FILTERED total, not the
        // current page's — the page size is a display choice and must not
        // change what a total means.
        $data['totals'] = (clone $query)->reorder()->selectRaw(
            'COALESCE(SUM(advance_amount), 0) AS advance_amount,'
            .' COALESCE(SUM(amount), 0) AS amount,'
            .' COALESCE(SUM(less_amount), 0) AS less_amount,'
            .' COALESCE(SUM(vat_deducted_amount), 0) AS vat,'
            .' COALESCE(SUM(ait_deducted_amount), 0) AS ait,'
            .' COALESCE(SUM(total_amount), 0) AS total_amount'
        )->first();

        $data['totalAmount']   = $data['totals']->total_amount;
        $data['orderpayments'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.accounts.orderpayments.inc.table', $data)) {
            return $response;
        }

        $data['customers'] = User::where('type', 'customer')->get(['id', 'company_name']);

        return view('admin.accounts.orderpayments.view', $data);
    }


    public function create(Request $request)
    {
        // Opened without an invoice (the dashboard button): ask which one.
        if (!$request->filled('order_id')) {
            $orders = Order::where(fn ($q) => $q->whereNull('status')->orWhere('status', '!=', 'Deleted'))
                ->where('order_due', '>', 0.009)
                ->with('customer:id,name,company_name,mobile')
                ->orderBy('date')->orderBy('id')
                ->get();

            return view('admin.accounts.orderpayments.choose', compact('orders'));
        }

        $data['order'] = Order::findOrFail($request->order_id);
        $data['summary'] = OrderSummary::of($data['order']);

        return view('admin.accounts.orderpayments.create', $data);
    }

    /**
     * The receive screen posts `advance_amount`: exactly how much to take from
     * the customer's advance. A caller that posts `payment_type` instead
     * (Advanced / Both) has the advance fill whatever is left open.
     */
    public function store(Request $request)
    {
        $request->validate([
            'order_id'       => 'required|exists:orders,id',
            'payment_type'   => 'nullable|in:Account,Advanced,Both',
            'amount'         => 'nullable|numeric|min:0',
            'advance_amount' => 'nullable|numeric|min:0',
            'date'           => ['nullable', 'date', new \App\Rules\OpenFinancialYear],
            'note'           => 'nullable|string|max:1000',
        ] + $this->deductionRules());

        $chosen = $request->has('advance_amount');
        $type   = $request->payment_type ?: 'Account';
        $cash   = !$chosen && $type === 'Advanced' ? 0.0 : round((float) $request->amount, 2);

        if ($cash > 0) {
            $this->validateAccount($request);
        }

        // Read before the transaction, so the first statement inside it is the lock (SAL-03).
        $customerId = (int) Order::whereKey($request->order_id)->value('customer_id');

        DB::transaction(function () use ($request, $chosen, $type, $cash, $customerId) {
            // The customer first: two receipts on different orders of one customer both spend the same
            // advance, and an order lock does not stop that (SAL-03). CustomerDuePaymentController takes
            // the same lock, so a due payment and a receipt queue as well.
            User::lockForUpdate()->find($customerId);

            // Locked so two submits cannot both settle the same due.
            $order = Order::lockForUpdate()->findOrFail($request->order_id);
            $due   = OrderBalance::figures($order)['due'];
            $less  = $this->deductionColumns($request)['less_amount'];

            $this->checkDeductions($request, $order);
            $this->checkAgainstDue($cash + $less, $due);

            $balance = (float) $order->customer?->customeradvancebalance($order->customer_id);
            $advance = 0.0;

            if ($chosen) {
                $advance = round((float) $request->advance_amount, 2);

                if ($advance > $balance + 0.009) {
                    throw ValidationException::withMessages([
                        'advance_amount' => 'Only ' . number_format(max(0, $balance), 2) . ' is available in advance.',
                    ]);
                }

                $this->checkAgainstDue($cash + $less + $advance, $due);
            } elseif ($type !== 'Account') {
                // The advance fills whatever cash and deductions leave open — never more.
                $advance = round(max(0, min($balance, $due - $cash - $less)), 2);

                if ($type === 'Advanced' && $advance <= 0) {
                    throw ValidationException::withMessages([
                        'payment_type' => $balance <= 0
                            ? 'This customer has no advance balance.'
                            : 'Nothing is left to settle from the advance.',
                    ]);
                }
            }

            if ($cash + $advance + $less <= 0) {
                throw ValidationException::withMessages(['amount' => 'Enter an amount to receive.']);
            }

            $payment = OrderPayment::create(array_merge($this->deductionColumns($request), [
                'advance_amount'    => $advance,
                'amount'            => $cash,
                'total_amount'      => round($advance + $cash, 2),
                'customer_id'       => $order->customer_id,
                'order_id'          => $order->id,
                'payment_method_id' => $cash > 0 ? $request->payment_method_id : null,
                'account_id'        => $cash > 0 ? $request->account_id : null,
                'date'              => $request->date ?: date('Y-m-d'),
                'year'              => date('Y', strtotime($request->date ?: 'now')),
                'note'              => $request->note,
                'entry_id'          => auth('admin')->id(),
                'status'            => 'Paid',
                'payment_type'      => $advance > 0 ? ($cash > 0 ? 'Both' : 'Advanced') : 'Account',
            ]));

            $payment->tnx_no = 'SOP000' . $payment->id;
            $payment->save();

            $this->record($request, $payment);
            OrderBalance::refresh($order);
        });

        return to_route('admin.order.show', $request->order_id)
            ->withNotify([['success', 'Order Payment successfully Added']]);
    }

    public function edit(OrderPayment $orderpayment)
    {
        return view('admin.accounts.orderpayments.edit', compact('orderpayment'));
    }

    public function update(Request $request, OrderPayment $orderpayment)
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

        DB::transaction(function () use ($request, $orderpayment, $cash) {
            User::lockForUpdate()->find($orderpayment->customer_id); // SAL-03: same lock as store()

            // Customer and order are not re-pointed on an edit.
            $order     = Order::lockForUpdate()->findOrFail($orderpayment->order_id);
            $uncovered = CustomerBalance::uncoveredRefunds((int) $order->customer_id);
            $less  = $this->deductionColumns($request)['less_amount'];
            $own   = $orderpayment->amount + $orderpayment->less_amount + $orderpayment->advance_amount;
            $room  = OrderBalance::figures($order)['due'] + $own;

            $this->checkDeductions($request, $order, $orderpayment->id);

            // Only an increase can over-settle; correcting downwards is always allowed.
            if ($cash + $less + $orderpayment->advance_amount > $own + 0.009) {
                $this->checkAgainstDue($cash + $less + $orderpayment->advance_amount, $room);
            }

            // deductionColumns() recomputes less_amount from the VAT/AIT/Other
            // boxes, so an edit cannot leave the total disagreeing with its parts.
            $orderpayment->update(array_merge($this->deductionColumns($request), [
                'amount'            => $cash,
                'total_amount'      => round($cash + (float) $orderpayment->advance_amount, 2),
                'date'              => $request->date ?: $orderpayment->date,
                'note'              => $request->note,
                'payment_method_id' => $cash > 0 ? $request->payment_method_id : null,
                'account_id'        => $cash > 0 ? $request->account_id : null,
                'edit_id'           => auth('admin')->id(),
                'edit_at'           => now(),
            ]));

            $this->record($request, $orderpayment);
            OrderBalance::refresh($order);
            CustomerBalance::assertRefundsStillCovered((int) $order->customer_id, $uncovered);
        });

        return to_route('admin.orderpayment.index')
            ->withNotify([['success', 'Order Payment successfully Updated']]);
    }

    public function destroy(OrderPayment $orderpayment)
    {
        DB::transaction(function () use ($orderpayment) {
            User::lockForUpdate()->find($orderpayment->customer_id); // SAL-03

            $order     = Order::lockForUpdate()->find($orderpayment->order_id);
            $uncovered = $order ? CustomerBalance::uncoveredRefunds((int) $order->customer_id) : [];

            // Otherwise the VAT/AIT rows and their ledger entries outlive the
            // payment, and the holding account keeps claiming tax that is gone.
            $this->clearTaxDeductions('order_payments', $orderpayment->id);
            $orderpayment->delete();

            PaymentLedger::sync(2, $orderpayment->id, $orderpayment->tnx_no, 'credit', 0, []);
            PaymentLedger::syncAccounts([$orderpayment->account_id]);

            if ($order) {
                OrderBalance::refresh($order);
                CustomerBalance::assertRefundsStillCovered((int) $order->customer_id, $uncovered);
            }
        });

        return back()->withNotify([['success', 'Order Payment deleted successfully']]);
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

    /**
     * A customer can withhold part of the tax, but across all payments never
     * more than the invoice carries.
     */
    private function checkDeductions(Request $request, Order $order, int $ignore = 0): void
    {
        $others = OrderPayment::where('order_id', $order->id)->where('id', '!=', $ignore);

        $tooMuch = $this->deductionExceedsDocument(
            $request,
            (float) $order->vat_amount - (float) $order->orderreturn()->sum('vat_amount') - (float) (clone $others)->sum('vat_deducted_amount'),
            (float) $order->ait_amount - (float) $order->orderreturn()->sum('ait_amount') - (float) (clone $others)->sum('ait_deducted_amount'),
        );

        if ($tooMuch) {
            throw ValidationException::withMessages(['vat_deducted_amount' => $tooMuch]);
        }
    }

    private function checkAgainstDue(float $settling, float $due): void
    {
        if ($settling > $due + 0.009) {
            throw ValidationException::withMessages([
                'amount' => 'This settles ' . number_format($settling, 2) . ' but only ' . number_format(max(0, $due), 2)
                    . ' is due on the order. Record any extra money as a customer advance.',
            ]);
        }
    }

    /** The bank ledger, the account balance and the tax holding accounts. */
    private function record(Request $request, OrderPayment $payment): void
    {
        PaymentLedger::sync(2, $payment->id, $payment->tnx_no, 'credit', (float) $payment->amount, [
            'date'              => $payment->date,
            'account_id'        => $payment->account_id,
            'payment_method_id' => $payment->payment_method_id,
            'client_id'         => $payment->customer_id,
            'note'              => $payment->note,
            'advance_amount'    => $payment->advance_amount,
        ]);

        // VAT/AIT withheld by the customer: settles the invoice, never touches
        // the bank account, and lands in its own holding account.
        $this->syncTaxDeductions(
            $request,
            'sales',
            'order_payments',
            $payment->id,
            $payment->order_id,
            $payment->customer_id,
            $payment->date
        );
    }
}
