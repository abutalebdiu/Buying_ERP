<?php

namespace App\Http\Controllers\Admin\Order;

 
use App\Models\User;
use App\Models\Order\Order;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\Order\OrderReturn;
use App\Lib\CustomerBalance;
use App\Lib\OrderBalance;
use App\Lib\OrderReturnValue;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Http\Controllers\Controller;
use Maatwebsite\Excel\Facades\Excel;

class OrderReturnController extends Controller
{
    use \App\Traits\AjaxTable;


    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL'             => null,
            'Order ID'       => 'order.oid',
            'Customer'       => 'customer.name',
            'QTY'            => fn ($r) => 0 + $r->orderreturndetail_sum_qty,
            'Amount'         => fn ($r) => number_format($r->totalamount, 2),
            'Date'           => fn ($r) => optional($r->created_at)?->format('d-m-Y'),
            'Entry By'       => 'entryuser.name',
            'Payment Status' => 'payment_status',
        ];
    }

    public function index(Request $request)
    {
        $query = OrderReturn::query()
            ->with(['order:id,oid', 'customer:id,name', 'entryuser:id,name'])
            ->withSum('orderreturndetail as orderreturndetail_sum_qty', 'qty')
            ->latest();

        if ($request->customer_id) {
            $query->where('customer_id', $request->customer_id);
        }

        $this->applySearch($request, $query, ['order.oid', 'customer.name']);
        // order_returns has no `date` column — the old whereBetween('date', ...)
        // was a SQL error waiting to happen. The screen shows created_at, so
        // that is what the range filters.
        $this->applyDateRange($request, $query, 'created_at');

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Order Return List')) {
            return $file;
        }

        $data['totalAmount']  = (clone $query)->reorder()->sum('totalamount');
        $data['orderreturns'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.orders.orderreturns.inc.table', $data)) {
            return $response;
        }

        $data['customers'] = User::where('type', 'customer')->get(['id', 'name']);

        return view('admin.orders.orderreturns.view', $data);
    }


    public function create(Request $request)
    {
        // A return is always against one order: opened from that order's row or page.
        if (! $request->filled('order_id')) {
            $notify[] = ['info', 'Open the order on the order list and choose Order Return there.'];
            return to_route('admin.order.index')->withNotify($notify);
        }

        $order = Order::with('orderdetail.product', 'orderdetail.orderreturndetail', 'orderreturn', 'customer', 'reference')
            ->findOrFail($request->order_id);

        return view('admin.orders.orderreturns.form', ['order' => $order, 'orderreturn' => new OrderReturn()]);
    }

    public function store(Request $request)
    {
        $this->validateForm($request);
        $request->validate(['order_id' => 'required|exists:orders,id']);

        $orderreturn = DB::transaction(function () use ($request) {
            // Locked so two submits cannot both return the same goods.
            $order = Order::lockForUpdate()->findOrFail($request->order_id);

            return $this->save(new OrderReturn([
                'order_id'       => $order->id,
                'customer_id'    => $order->customer_id,
                'payment_status' => 'Unpaid',
                'entry_id'       => auth('admin')->id(),
            ]), $order, $request);
        });

        return to_route('admin.orderreturn.show', $orderreturn->id)
            ->withNotify([['success', 'Order Return successfully Added']]);
    }

    public function show(OrderReturn $orderreturn)
    {
        $orderreturn->load('orderreturndetail.product', 'order', 'customer');
        $order = $orderreturn->order;

        // What may still be paid back in cash on this return.
        $refunded   = (float) $orderreturn->paidamount($orderreturn->id);
        $credit     = $order ? CustomerBalance::refundableCredit($order) : 0;
        $refundable = round(max(0, min($orderreturn->totalamount - $refunded, $credit)), 2);

        return view('admin.orders.orderreturns.show', compact('orderreturn', 'refunded', 'refundable'));
    }

    public function edit(OrderReturn $orderreturn)
    {
        $order = Order::with('orderdetail.product', 'orderdetail.orderreturndetail', 'orderreturn', 'customer', 'reference')
            ->findOrFail($orderreturn->order_id);

        return view('admin.orders.orderreturns.form', compact('order', 'orderreturn'));
    }

    public function update(Request $request, OrderReturn $orderreturn)
    {
        $this->validateForm($request);

        DB::transaction(function () use ($request, $orderreturn) {
            $order = Order::lockForUpdate()->findOrFail($orderreturn->order_id);

            $orderreturn->fill(['edit_id' => auth('admin')->id(), 'edit_at' => now()]);
            $this->save($orderreturn, $order, $request);
        });

        return to_route('admin.orderreturn.show', $orderreturn->id)
            ->withNotify([['success', 'Order Return successfully Updated']]);
    }

    private function validateForm(Request $request): void
    {
        $request->validate([
            'qty'             => 'required|array',
            'qty.*'           => 'nullable|numeric|min:0',
            'discount_amount' => 'nullable|numeric|min:0',
            'ait_amount'      => 'nullable|numeric|min:0',
            'vat_amount'      => 'nullable|numeric|min:0',
        ], [], ['qty.*' => 'return quantity']);
    }

    /**
     * `qty` is keyed by order_details.id. Price and cost come from the order
     * line, never from the page.
     */
    private function save(OrderReturn $orderreturn, Order $order, Request $request): OrderReturn
    {
        $others   = $order->orderreturn()->where('id', '!=', $orderreturn->id ?? 0)->with('orderreturndetail')->get();
        $returned = $others->flatMap->orderreturndetail->groupBy('order_detail_id')->map->sum('qty');
        $lines    = [];
        $gross    = 0;
        $left     = 0;

        foreach ($order->orderdetail()->with('product')->get() as $detail) {
            $available = round((float) $detail->qty - (float) ($returned[$detail->id] ?? 0), 3);
            $qty       = round((float) ($request->qty[$detail->id] ?? 0), 3);

            if ($qty > $available) {
                throw ValidationException::withMessages([
                    "qty.{$detail->id}" => ($detail->product?->name ?? 'Item') . ": only {$available} can be returned.",
                ]);
            }

            $left += $available - $qty;

            if ($qty <= 0) {
                continue;
            }

            $amount = round((float) $detail->price * $qty, 2);
            $gross += $amount;

            $lines[] = [
                'order_detail_id' => $detail->id,
                'product_id'      => $detail->product_id,
                'purchase_price'  => (float) $detail->purchase_price,
                'purchase_total'  => round((float) $detail->purchase_price * $qty, 2),
                'price'           => (float) $detail->price,
                'qty'             => $qty,
                'amount'          => $amount,
                'entry_id'        => auth('admin')->id(),
            ];
        }

        if (!$lines) {
            throw ValidationException::withMessages(['qty' => 'Enter a return quantity for at least one item.']);
        }

        $value = OrderReturnValue::calculate($order, $gross, $left < 0.001, [
            'discount' => (float) $others->sum('discount_amount'),
            'ait'      => (float) $others->sum('ait_amount'),
            'vat'      => (float) $others->sum('vat_amount'),
            'total'    => (float) $others->sum('totalamount'),
        ], $request->only('discount_amount', 'ait_amount', 'vat_amount'));

        if ($orderreturn->exists) {
            $refunded = (float) $orderreturn->paidamount($orderreturn->id);

            if ($value['totalamount'] < $refunded - 0.009) {
                throw ValidationException::withMessages([
                    'total_amount' => number_format($refunded, 2) . ' has already been refunded on this return.',
                ]);
            }
        }

        $uncovered = CustomerBalance::uncoveredRefunds((int) $order->customer_id);

        $orderreturn->fill($value + ['purchase_total' => array_sum(array_column($lines, 'purchase_total'))])->save();
        $orderreturn->orderreturndetail()->delete();
        $orderreturn->orderreturndetail()->createMany($lines);

        // An order's return figures are the sum of all its returns, not the latest one.
        OrderBalance::refresh($order);

        if ($orderreturn->wasChanged('totalamount')) {
            CustomerBalance::assertRefundsStillCovered((int) $order->customer_id, $uncovered, 'total_amount');
        }

        return $orderreturn;
    }

    public function destroy(OrderReturn $orderreturn)
    {
        if ($orderreturn->paidamount($orderreturn->id) > 0) {
            return back()->withNotify([['error', 'This return has been refunded. Remove the return payment first.']]);
        }

        DB::transaction(function () use ($orderreturn) {
            $order     = Order::lockForUpdate()->find($orderreturn->order_id);
            $uncovered = $order ? CustomerBalance::uncoveredRefunds((int) $order->customer_id) : [];

            $orderreturn->orderreturndetail()->delete();
            $orderreturn->delete();

            if ($order) {
                OrderBalance::refresh($order);
                CustomerBalance::assertRefundsStillCovered((int) $order->customer_id, $uncovered);
            }
        });

        return to_route('admin.orderreturn.index')->withNotify([['success', 'Order Return deleted successfully']]);
    }
}
