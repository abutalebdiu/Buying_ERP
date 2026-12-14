<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Account\CustomerAdvance;
use App\Models\Account\CustomerDuePayment;
use App\Models\Account\OrderPayment;
use App\Models\Order\Order;
use Illuminate\Http\Request;

/**
 * The customer / supplier portal.
 *
 * Everything here is scoped to the signed-in account and is read-only: a
 * customer can see what they were invoiced, what they paid and what is still
 * owed, but the portal never writes to an order or a payment. Money moves only
 * through the admin screens, where it is recorded against an account and the
 * ledger.
 *
 * Suppliers share the same login. They have no sales orders, so their pages
 * show their own side of the relationship rather than an empty customer view.
 */
class UserController extends Controller
{
    /** The signed-in account, whichever side of the business it is on. */
    protected function party()
    {
        return auth()->user();
    }

    public function home()
    {
        $user = $this->party();

        $orders = Order::where('customer_id', $user->id);

        $data['user']          = $user;
        $data['totalOrders']   = (clone $orders)->count();
        $data['totalInvoiced'] = (float) (clone $orders)->sum('net_amount');
        $data['totalPaid']     = (float) OrderPayment::where('customer_id', $user->id)->sum('amount')
                               + (float) OrderPayment::where('customer_id', $user->id)->sum('less_amount')
                               + (float) OrderPayment::where('customer_id', $user->id)->sum('advance_amount');

        // The opening balance is what they owed before the system started.
        $data['openingDue'] = (float) ($user->opening_due ?? 0);
        $data['totalDue']   = round($data['openingDue'] + $data['totalInvoiced'] - $data['totalPaid'], 2);

        $data['advanceBalance'] = round(
            (float) CustomerAdvance::where('customer_id', $user->id)->sum('amount')
            - (float) CustomerAdvance::where('customer_id', $user->id)->sum('used_amount'),
            2
        );

        $data['recentOrders'] = (clone $orders)->latest()->limit(5)
            ->get(['id', 'oid', 'invoice_no', 'date', 'net_amount', 'paid_amount', 'payment_status']);

        $data['recentPayments'] = OrderPayment::where('customer_id', $user->id)
            ->latest()->limit(5)
            ->get(['id', 'tnx_no', 'date', 'amount', 'less_amount', 'advance_amount']);

        $data['pageTitle'] = 'Dashboard';

        return view('user.dashboard', $data);
    }

    public function orders(Request $request)
    {
        $user = $this->party();

        $query = Order::where('customer_id', $user->id)->latest();

        if ($request->status) {
            $query->where('payment_status', $request->status);
        }

        if ($request->start_date && $request->end_date) {
            $query->whereBetween('date', [$request->start_date, $request->end_date]);
        }

        if ($search = trim((string) $request->search)) {
            $query->where(function ($q) use ($search) {
                $q->where('oid', 'like', "%$search%")
                  ->orWhere('invoice_no', 'like', "%$search%");
            });
        }

        $data['orders']    = $query->paginate(20)->withQueryString();
        $data['user']      = $user;
        $data['pageTitle'] = 'My Orders';

        return view('user.orders', $data);
    }

    public function orderShow($id)
    {
        // Scoped to the signed-in customer, so an id from somebody else's
        // account is a 404 rather than a way to read their invoice.
        $order = Order::where('customer_id', $this->party()->id)
            ->with(['orderdetail.product:id,name,code', 'orderpayments'])
            ->findOrFail($id);

        return view('user.order_show', [
            'order'     => $order,
            'user'      => $this->party(),
            'pageTitle' => 'Order '.($order->oid ?: $order->invoice_no),
        ]);
    }

    public function payments(Request $request)
    {
        $user = $this->party();

        $query = OrderPayment::where('customer_id', $user->id)
            ->with('order:id,oid,invoice_no')
            ->latest();

        if ($request->start_date && $request->end_date) {
            $query->whereBetween('date', [$request->start_date, $request->end_date]);
        }

        $data['payments']  = $query->paginate(20)->withQueryString();
        $data['user']      = $user;
        $data['pageTitle'] = 'My Payments';

        return view('user.payments', $data);
    }

    /**
     * A running statement: every invoice and every payment in date order, with
     * the balance after each line — the document a customer asks for when they
     * want to check what they owe.
     */
    public function statement(Request $request)
    {
        $user = $this->party();

        $from = $request->start_date ?: date('Y-m-01');
        $to   = $request->end_date ?: date('Y-m-t');

        $lines = [];

        foreach (Order::where('customer_id', $user->id)->whereBetween('date', [$from, $to])->get() as $o) {
            $lines[] = [
                'date'    => $o->date,
                'ref'     => $o->oid ?: $o->invoice_no,
                'type'    => 'Invoice',
                'debit'   => (float) $o->net_amount,
                'credit'  => 0.0,
            ];
        }

        foreach (OrderPayment::where('customer_id', $user->id)->whereBetween('date', [$from, $to])->get() as $p) {
            // less_amount is tax the customer withheld at source: it settles the
            // invoice without cash, so it belongs on the statement as a credit.
            $lines[] = [
                'date'   => $p->date,
                'ref'    => $p->tnx_no,
                'type'   => 'Payment',
                'debit'  => 0.0,
                'credit' => (float) $p->amount + (float) $p->less_amount + (float) $p->advance_amount,
            ];
        }

        foreach (CustomerDuePayment::where('customer_id', $user->id)->whereBetween('date', [$from, $to])->get() as $d) {
            $lines[] = [
                'date'   => $d->date,
                'ref'    => $d->tnx_no ?: 'Due payment',
                'type'   => 'Due Payment',
                'debit'  => 0.0,
                'credit' => (float) $d->total_amount,
            ];
        }

        usort($lines, fn ($a, $b) => strcmp((string) $a['date'], (string) $b['date']));

        // Everything before the window, so the statement opens where the last
        // one closed instead of at zero.
        $opening = (float) ($user->opening_due ?? 0)
            + (float) Order::where('customer_id', $user->id)->whereDate('date', '<', $from)->sum('net_amount')
            - (float) OrderPayment::where('customer_id', $user->id)->whereDate('date', '<', $from)->sum('amount')
            - (float) OrderPayment::where('customer_id', $user->id)->whereDate('date', '<', $from)->sum('less_amount')
            - (float) OrderPayment::where('customer_id', $user->id)->whereDate('date', '<', $from)->sum('advance_amount')
            - (float) CustomerDuePayment::where('customer_id', $user->id)->whereDate('date', '<', $from)->sum('total_amount');

        $balance = $opening;
        foreach ($lines as $i => $line) {
            $balance += $line['debit'] - $line['credit'];
            $lines[$i]['balance'] = round($balance, 2);
        }

        return view('user.statement', [
            'user'      => $user,
            'lines'     => $lines,
            'opening'   => round($opening, 2),
            'closing'   => round($balance, 2),
            'from'      => $from,
            'to'        => $to,
            'pageTitle' => 'Statement',
        ]);
    }
}
