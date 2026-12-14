<?php

namespace App\Http\Controllers\Admin\Report;

use App\Http\Controllers\Controller;
use App\Models\Account\OrderPayment;
use App\Models\Account\OrderSupplierPayment;
use App\Models\Order\Order;
use App\Models\Order\Purchse;
use App\Traits\PrintTrait;
use Illuminate\Http\Request;
use App\Traits\ProcessByDate;

class PurcheseSaleController extends Controller
{

    use ProcessByDate, PrintTrait;
    /**
     * Display the purchase and sale report index page.
     *
     * @param Request $request The HTTP request object.
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */

    public function purchasesell(Request $request)
    {
        $data['range_date'] = $this->processByDateRange($request)[0] . 'to' . $this->processByDateRange($request)[1];

        $data['total_purchase'] = $this->getTotalPurchase($request);
        $data['purches_include_tax'] = $this->getPurchesIncludeTax($request);
        $data['purchese_discount'] = $this->getPurcheseDiscount($request);
        $data['purches_due'] = $this->getPurchesDue($request);
        $data['total_sale'] = $this->getSale($request);
        $data['sale_include_sale_tax'] = $this->getIncludeSaleTax($request);
        $data['sale_vat'] = $this->getOrderVat($request);
        $data['sale_discount'] = $this->getOrderDiscount($request);
        $data['sale_due'] = $this->getOrderDue($request);

        if(isset($request->print_type) && $request->print_type != ''){
            return $this->print($request, 'purchasesell', $data);
        }

        return view('report.purchasesell.index', $data);
    }


    protected function getTotalPurchase($request)
    {
        $from = $this->processByDateRange($request)[0];
        $to = $this->processByDateRange($request)[1];

        $purchase = $this->wherePeriod(Purchse::query(), $from, $to)->sum('totalamount');
        return $purchase;
    }


    protected function getPurchesIncludeTax($request)
    {
        $from = $this->processByDateRange($request)[0];
        $to = $this->processByDateRange($request)[1];

        $purchase = $this->wherePeriod(Purchse::query(), $from, $to)->sum('vat');
        return $purchase;
    }

    protected function getPurcheseDiscount($request)
    {
        $from = $this->processByDateRange($request)[0];
        $to = $this->processByDateRange($request)[1];

        $purchase = $this->wherePeriod(Purchse::query(), $from, $to)->sum('discount');
        return $purchase;
    }

    protected function getPurchesDue($request)
    {
        $from = $this->processByDateRange($request)[0];
        $to = $this->processByDateRange($request)[1];

        $payment = $this->wherePeriod(OrderSupplierPayment::query(), $from, $to)->sum('amount');
        $order = $this->wherePeriod(Purchse::query(), $from, $to)->sum('totalamount');
        return $payment - $order;
    }


    protected function getSale($request)
    {
        $from = $this->processByDateRange($request)[0];
        $to = $this->processByDateRange($request)[1];

        $amount = $this->wherePeriod(Order::query(), $from, $to)->sum('totalamount');
        return $amount;
    }

    protected function getIncludeSaleTax($request)
    {
        $from = $this->processByDateRange($request)[0];
        $to = $this->processByDateRange($request)[1];

        $amount = $this->wherePeriod(Order::query(), $from, $to)->sum('vat_amount');
        return $amount;
    }


    protected function getOrderDiscount($request)
    {
        $from = $this->processByDateRange($request)[0];
        $to = $this->processByDateRange($request)[1];

        $amount = $this->wherePeriod(Order::query(), $from, $to)->sum('discount_amount');
        return $amount;
    }


    protected function getOrderVat($request)
    {
        $from = $this->processByDateRange($request)[0];
        $to = $this->processByDateRange($request)[1];

        $amount = $this->wherePeriod(Order::query(), $from, $to)->sum('vat_amount');
        return $amount;
    }

    protected function getOrderDue($request)
    {
        $from = $this->processByDateRange($request)[0];
        $to = $this->processByDateRange($request)[1];

        $payment = $this->wherePeriod(OrderPayment::query(), $from, $to)->sum('amount');
        $order = $this->wherePeriod(Order::query(), $from, $to)->sum('totalamount');
        return $payment - $order;
    }

}
