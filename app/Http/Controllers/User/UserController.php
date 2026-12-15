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

        if (in_array(strtolower((string) $user->type), ['buyer', 'factory'], true)) {
            return $this->portalHome($user);
        }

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

    /** Home page for a buyer or factory: what is waiting on them and what is coming up. */
    protected function portalHome($user)
    {
        $today = now()->toDateString();
        $soon = now()->addDays(30)->toDateString();
        $data = ['user' => $user, 'title' => 'Dashboard', 'kind' => \App\Support\Portal::kind($user)];

        if ($data['kind'] === 'buyer') {
            $orders = \App\Support\Portal::buyerOrders($user->id);
            $orderIds = (clone $orders)->pluck('id');
            $data['openOrders'] = (clone $orders)->whereNotIn('order_status', ['Cancelled', 'Closed', 'Shipped'])->count();
            $data['samplesWaiting'] = \DB::table('samples as m')->join('styles as s', 's.id', '=', 'm.style_id')->whereNull('m.deleted_at')
                ->where('s.buyer_id', $user->id)->whereNotNull('m.sent_on')->where(fn ($q) => $q->whereNull('m.result')->orWhere('m.result', 'pending'))->count();
            $data['shipmentsSoon'] = \App\Support\Portal::buyerShipments($user->id)->whereIn('stage', ['shipped'])->where(fn ($q) => $q->whereNull('eta')->orWhere('eta', '>=', $today))->count();
            $data['lateTasks'] = \DB::table('ta_tasks')->whereNull('deleted_at')->whereIn('order_id', $orderIds)->whereNull('actual_on')->where('planned_on', '<', $today)->count();
            $data['commissionOpen'] = \DB::table('commission_invoices as i')->leftJoin('currencies as c', 'c.id', '=', 'i.currency_id')->whereNull('i.deleted_at')
                ->where('i.payer_id', $user->id)->whereRaw('i.amount > i.received_amount')->groupBy('c.code')
                ->selectRaw('c.code, sum(i.amount - i.received_amount) open')->pluck('open', 'code');
            $data['upcoming'] = \DB::table('order_details as d')->join('orders as o', 'o.id', '=', 'd.order_id')->leftJoin('styles as s', 's.id', '=', 'd.style_id')
                ->whereNull('d.deleted_at')->whereIn('o.id', $orderIds)->whereBetween('d.ship_on', [$today, $soon])
                ->orderBy('d.ship_on')->limit(8)->get(['o.id', 'o.oid', 's.style_no', 'd.qty', 'd.ship_on']);
        } else {
            $pos = \App\Support\Portal::factoryPos($user->id);
            $data['posWaiting'] = (clone $pos)->where('stage', 'issued')->whereNull('factory_answer')->count();
            $data['posOpen'] = (clone $pos)->where('stage', 'issued')->count();
            $data['todayQty'] = (float) \DB::table('production_updates')->whereNull('deleted_at')->where('factory_id', $user->id)->where('report_on', $today)->sum('qty');
            $data['qcFailed'] = \DB::table('inspections')->whereNull('deleted_at')->where('factory_id', $user->id)->whereNotNull('finished_at')
                ->where('result', 'fail')->where('inspected_on', '>=', now()->subDays(30)->toDateString())->count();
            $data['upcoming'] = (clone $pos)->where('stage', 'issued')->whereBetween('ship_on', [$today, $soon])->leftJoin('orders as o', 'o.id', '=', 'factory_pos.order_id')
                ->orderBy('factory_pos.ship_on')->limit(8)->get(['factory_pos.id', 'factory_pos.code', 'o.oid', 'factory_pos.ship_on', 'factory_pos.factory_answer']);
        }

        return view('user.portal.home', $data);
    }
}
