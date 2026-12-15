<?php

namespace App\Http\Controllers\Admin\Report;

use App\Http\Controllers\Controller;
use App\Models\Account\OrderPayment;
use App\Models\Account\OrderSupplierPayment;
use App\Models\Order\Order;
use App\Models\Order\OrderReturn;
use App\Models\Order\PurchaseReturn;
use App\Models\Order\Purchse;
use App\Support\Finance;
use App\Traits\PrintTrait;
use App\Traits\ProcessByDate;
use Illuminate\Http\Request;

/**
 * Purchase & Sale summary for a period: what was bought and sold, the tax and
 * discount in it, the returns, what was paid or collected, and what is left.
 *
 * "Left to pay" and "left to collect" are the period's own documents less the
 * returns and the money moved in the same period, so a positive figure is
 * money still owed. Orders count as sales only where the books count them
 * (Order::scopeCountedAsSales()); payments to factories for export orders are
 * not purchases and are left out.
 */
class PurcheseSaleController extends Controller
{
    use ProcessByDate, PrintTrait;

    public function purchasesell(Request $request)
    {
        [$from, $to] = $this->processByDateRange($request);
        $created = [substr($from, 0, 10) . ' 00:00:00', substr($to, 0, 10) . ' 23:59:59'];
        $live = fn ($q) => $q->where(fn ($w) => $w->whereNull('status')->orWhere('status', '!=', 'Deleted'));
        $sales = Finance::ordersPostSales();

        $purchases = $live($this->wherePeriod(Purchse::query(), $from, $to));
        $p = [
            'total'    => (float) (clone $purchases)->sum('totalamount'),
            'vat'      => (float) (clone $purchases)->sum('vat'),
            'discount' => (float) (clone $purchases)->sum('discount'),
            'returns'  => (float) $live(PurchaseReturn::query()->whereBetween('created_at', $created))->sum('amount'),
            'paid'     => (float) $live($this->wherePeriod(OrderSupplierPayment::query(), $from, $to))
                ->whereNull('factory_payable_id')->whereNull('factory_po_id')->sum('amount'),
        ];
        $p['net'] = $p['total'] - $p['returns'];
        $p['due'] = $p['net'] - $p['paid'];

        $orders = $live($this->wherePeriod(Order::countedAsSales(), $from, $to));
        $s = [
            'total'    => (float) (clone $orders)->sum('totalamount'),
            'vat'      => (float) (clone $orders)->sum('vat_amount'),
            'discount' => (float) (clone $orders)->sum('discount_amount'),
            'returns'  => $sales ? (float) $live(OrderReturn::query()->whereBetween('created_at', $created))->sum('totalamount') : 0.0,
            'paid'     => $sales ? (float) $live($this->wherePeriod(OrderPayment::query(), $from, $to))
                ->where('order_id', '!=', 0)->sum('amount') : 0.0,
        ];
        $s['net'] = $s['total'] - $s['returns'];
        $s['due'] = $s['net'] - $s['paid'];

        $data = [
            'range_date'   => substr($from, 0, 10) . 'to' . substr($to, 0, 10),
            'purchase'     => $p,
            'sale'         => $s,
            'ordersAreSales' => $sales,
        ];

        if ($request->print_type) {
            return $this->print($request, 'purchasesell', $data);
        }

        return view('report.purchasesell.index', $data);
    }
}
