{{-- Shown on the sales-side and stock reports while Finance setting finance.order_sales is on "export" (Order::scopeCountedAsSales()). --}}
@unless (\App\Support\Finance::ordersPostSales())
<div class="alert alert-info rpt-note no-print d-flex gap-2 align-items-start">
    <i class="bi bi-info-circle mt-1"></i>
    <div>
        @if (!empty($stock))
            @lang('Buyer orders do not take goods out of this stock: under the export flow they are made at the factory and shipped from there.')
            @lang('Warehouse stock by lot and bin is in Stock on Hand.')
        @else
            @lang('Buyer orders are not counted as sales here, the same as in the accounts: the Finance setting counts export earnings through commercial invoices and commission.')
            @lang('Order values are in Order Profit and the Export Desk.')
        @endif
    </div>
</div>
@endunless
