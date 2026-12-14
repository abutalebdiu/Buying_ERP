<?php

namespace App\Http\Controllers\Admin\Account;
 
use App\Models\User;
use Illuminate\Http\Request;
use App\Lib\CustomerBalance;
use App\Lib\OrderBalance;
use App\Lib\PaymentLedger;
use App\Models\Order\Order;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use App\Models\Order\OrderReturn;
use App\Http\Controllers\Controller;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\OrderReturnPaymentExport;
use App\Models\Account\OrderReturnPayment;

class OrderReturnPaymentController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL'             => null,
            'Customer Name'  => 'customer.name',
            'Sales Order No' => 'orderreturn.order.oid',
            'Payment Method' => 'paymentmethod.name',
            'Account'        => 'account.title',
            'Amount'         => fn ($p) => number_format($p->amount, 2),
            'Date'           => 'date',
            'Entry By'       => 'entryuser.name',
        ];
    }

    public function index(Request $request)
    {
        $query = OrderReturnPayment::query()
            ->with([
                'customer:id,name', 'orderreturn.order:id,oid',
                'paymentmethod:id,name', 'account:id,title', 'entryuser:id,name',
            ])
            ->latest();

        if ($request->customer_id) {
            $query->where('customer_id', $request->customer_id);
        }

        $this->applySearch($request, $query, ['note', 'customer.name', 'paymentmethod.name', 'account.title']);
        $this->applyDateRange($request, $query, 'date');

        static::$pdfRecordsAs = 'orderreturnpayments';

        if ($file = $this->exportResponse(
            $request, clone $query, $this->exportColumns(), 'Order Return Payment List', [],
            'admin.accounts.orderreturnpayments.orderreturnpayment_pdf'
        )) {
            return $file;
        }

        $data['totalAmount']         = (clone $query)->reorder()->sum('amount');
        $data['orderreturnpayments'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.accounts.orderreturnpayments.inc.table', $data)) {
            return $response;
        }

        $data['customers'] = User::where('type', 'customer')->get(['id', 'name']);

        return view('admin.accounts.orderreturnpayments.view', $data);
    }


    public function create()
    {
        // admin.OrderReturnPayment.* does not exist; the real forms live under
        // accounts/orderreturnpayments and were never reached.
        //
        // Those forms were also copies of the SUPPLIER payment form: they asked
        // for a supplier and read $suppliers, while order_return_payments is
        // keyed by customer_id and order_return_id. Both are supplied here now.
        $data['customers']    = User::where('type', 'customer')->orderBy('name')->get(['id', 'name']);
        $data['orderreturns'] = OrderReturn::with('order:id,oid')->latest()->get(['id', 'order_id', 'totalamount']);

        return view('admin.accounts.orderreturnpayments.create', $data);
    }

    public function store(Request $request)
    {
        $this->validateForm($request);

        DB::transaction(function () use ($request) {
            $this->save(new OrderReturnPayment(['entry_id' => auth('admin')->id()]), $request);
        });

        return to_route('admin.orderreturnpayment.index')
            ->withNotify([['success', 'Order Return Payment successfully Added']]);
    }

    public function show(OrderReturnPayment $orderReturnPayment)
    {
         return view('admin.OrderReturnPayment.show',compact('orderReturnPayment'));
    }

    public function edit(OrderReturnPayment $orderreturnpayment)
    {
        $data['customers']    = User::where('type', 'customer')->orderBy('name')->get(['id', 'name']);
        $data['orderreturns'] = OrderReturn::with('order:id,oid')->latest()->get(['id', 'order_id', 'totalamount']);

        return view('admin.accounts.orderreturnpayments.edit',
            ['orderreturnpayment' => $orderreturnpayment], $data);
    }

    public function update(Request $request, OrderReturnPayment $orderreturnpayment)
    {
        $this->validateForm($request);

        DB::transaction(function () use ($request, $orderreturnpayment) {
            $orderreturnpayment->fill(['edit_id' => auth('admin')->id(), 'edit_at' => now()]);
            $this->save($orderreturnpayment, $request);
        });

        return to_route('admin.orderreturnpayment.index')
            ->withNotify([['success', 'Order Return Payment successfully Updated']]);
    }

    public function destroy(OrderReturnPayment $orderreturnpayment)
    {
        DB::transaction(function () use ($orderreturnpayment) {
            User::lockForUpdate()->find($orderreturnpayment->customer_id); // SAL-03

            $orderId = $orderreturnpayment->orderreturn?->order_id;

            $orderreturnpayment->delete();
            PaymentLedger::sync(10, $orderreturnpayment->id, $orderreturnpayment->tnx_no, 'debit', 0, []);
            PaymentLedger::syncAccounts([$orderreturnpayment->account_id]);

            if ($order = Order::find($orderId)) {
                OrderBalance::refresh($order);
            }
        });

        return back()->withNotify([['success', 'Order Return Payment deleted successfully']]);
    }

    private function validateForm(Request $request): void
    {
        $request->validate([
            'order_return_id'   => 'required|exists:order_returns,id',
            'customer_id'       => 'nullable|integer',
            'payment_method_id' => 'required|exists:payment_methods,id',
            'account_id'        => ['required', Rule::exists('accounts', 'id')->where('payment_method_id', $request->payment_method_id)],
            'amount'            => 'required|numeric|gt:0',
            'date'              => ['nullable', 'date', new \App\Rules\OpenFinancialYear],
        ], [], ['order_return_id' => 'order return', 'payment_method_id' => 'payment method', 'account_id' => 'account']);
    }

    /**
     * A refund is limited twice over: by what is left unrefunded on the return,
     * and by the credit the customer actually holds on the order. A return
     * against an unpaid invoice only reduces the due — no money goes back.
     */
    private function save(OrderReturnPayment $payment, Request $request): void
    {
        // SAL-03: the customer's credit is read below, so two refunds against one customer must queue. The
        // first statement is a locking read, so no snapshot exists before the customer lock is held.
        $return = OrderReturn::lockForUpdate()->findOrFail($request->order_return_id);
        User::lockForUpdate()->find($return->customer_id);

        $order  = Order::lockForUpdate()->findOrFail($return->order_id);

        if ($request->filled('customer_id') && (int) $request->customer_id !== (int) $return->customer_id) {
            throw ValidationException::withMessages(['order_return_id' => 'That return belongs to a different customer.']);
        }

        $previousOrder = $payment->exists ? $payment->orderreturn?->order_id : null;
        $amount        = round((float) $request->amount, 2);

        // This payment's own earlier figure is available again while it is edited.
        $ownOnReturn = $payment->exists && (int) $payment->order_return_id === (int) $return->id ? (float) $payment->amount : 0;
        $ownOnOrder  = (int) $previousOrder === (int) $order->id ? (float) $payment->amount : 0;

        $unrefunded = $return->totalamount - (float) $return->paidamount($return->id) + $ownOnReturn;
        $credit     = CustomerBalance::refundableCredit($order, $ownOnOrder);
        $limit      = round(max(0, min($unrefunded, $credit)), 2);

        if ($amount > $limit + 0.009) {
            throw ValidationException::withMessages([
                'amount' => $limit <= 0
                    ? 'Nothing is refundable on this return: it has been set off against what the customer still owes, or already refunded.'
                    : 'At most ' . number_format($limit, 2) . ' can be refunded on this return.',
            ]);
        }

        $previousAccount = $payment->account_id;

        $payment->fill([
            'order_return_id'   => $return->id,
            'customer_id'       => $return->customer_id,
            'payment_method_id' => $request->payment_method_id,
            'account_id'        => $request->account_id,
            'amount'            => $amount,
            'date'              => $request->date ?: date('Y-m-d'),
        ])->save();

        if (!$payment->tnx_no) {
            $payment->tnx_no = 'ORP00' . $payment->id;
            $payment->save();
        }

        PaymentLedger::sync(10, $payment->id, $payment->tnx_no, 'debit', $amount, [
            'date'              => $payment->date,
            'account_id'        => $payment->account_id,
            'payment_method_id' => $payment->payment_method_id,
            'client_id'         => $payment->customer_id,
            'note'              => $request->note,
        ]);
        PaymentLedger::syncAccounts([$previousAccount]);

        OrderBalance::refresh($order);

        if ($previousOrder && (int) $previousOrder !== (int) $order->id && ($old = Order::find($previousOrder))) {
            OrderBalance::refresh($old);
        }
    }
}
