{{--
    Reports, grouped by what they are about (2026-12-15): Accounts, Buyers & Suppliers,
    Sales/Purchase/Cost, Stock, People & Assets. Every old report link is kept; reports that
    live in a module (Budget vs Actual, Order Profit, Stock on Hand …) are listed here too, so
    every report can be found in one place. "Asset" (the asset list) moved out: it has its own
    menu. A link shows only where the route exists.
--}}
@php $rptRoutes = ['admin.reports.trialbalance', 'admin.reports.generalledger', 'admin.reports.incomestatement', 'admin.reports.balancesheet', 'admin.reports.cashflow', 'admin.reports.cashregister', 'admin.reports.ratios', 'admin.reports.profitloss', 'admin.budgetdesk.report']; @endphp
<li class="sidebar--menu sidebar--dropdown {{ menuActive($rptRoutes) }}">
    <a href="javascript:;" class="has-arrow">
        <div class="parent-icon"><i class="bi bi-journal-bookmark"></i></div>
        <div class="menu-title">@lang('Accounts Reports')</div>
    </a>
    <ul>
        @if (\Illuminate\Support\Facades\Route::has('admin.reports.trialbalance'))
        <li class="{{ menuActive('admin.reports.trialbalance') }}">
            <a href="{{ route('admin.reports.trialbalance') . "?filter=this_month" }}"><i class="bi bi-list-columns-reverse"></i>@lang('Trial Balance')</a>
        </li>
        @endif
        @if (\Illuminate\Support\Facades\Route::has('admin.reports.generalledger'))
        <li class="{{ menuActive('admin.reports.generalledger') }}">
            <a href="{{ route('admin.reports.generalledger') }}"><i class="bi bi-journal-text"></i>@lang('General Ledger')</a>
        </li>
        @endif
        @if (\Illuminate\Support\Facades\Route::has('admin.reports.incomestatement'))
        <li class="{{ menuActive('admin.reports.incomestatement') }}">
            <a href="{{ route('admin.reports.incomestatement') . "?filter=this_month" }}"><i class="bi bi-file-earmark-bar-graph"></i>@lang('Income Statement')</a>
        </li>
        @endif
        @if (\Illuminate\Support\Facades\Route::has('admin.reports.balancesheet'))
        <li class="{{ menuActive('admin.reports.balancesheet') }}">
            <a href="{{ route('admin.reports.balancesheet') . "?filter=this_month" }}"><i class="bi bi-clipboard-data"></i>@lang('Balance Sheet')</a>
        </li>
        @endif
        @if (\Illuminate\Support\Facades\Route::has('admin.reports.cashflow'))
        <li class="{{ menuActive('admin.reports.cashflow') }}">
            <a href="{{ route('admin.reports.cashflow') . "?filter=this_month" }}"><i class="bi bi-arrow-left-right"></i>@lang('Cash Flow')</a>
        </li>
        @endif
        @if (\Illuminate\Support\Facades\Route::has('admin.reports.cashregister'))
        <li class="{{ menuActive('admin.reports.cashregister') }}">
            <a href="{{ route('admin.reports.cashregister') . "?filter=this_month" }}"><i class="bi bi-cash-stack"></i>@lang('Cash Register')</a>
        </li>
        @endif
        @if (\Illuminate\Support\Facades\Route::has('admin.reports.ratios'))
        <li class="{{ menuActive('admin.reports.ratios') }}">
            <a href="{{ route('admin.reports.ratios') . "?filter=this_month" }}"><i class="bi bi-speedometer2"></i>@lang('Financial Ratios')</a>
        </li>
        @endif
        @if (\Illuminate\Support\Facades\Route::has('admin.reports.profitloss'))
        <li class="{{ menuActive('admin.reports.profitloss') }}">
            <a href="{{ route('admin.reports.profitloss') . "?filter=this_month" }}"><i class="bi bi-graph-up"></i>@lang('Profit / Loss Report')</a>
        </li>
        @endif
        @if (\Illuminate\Support\Facades\Route::has('admin.budgetdesk.report'))
        <li class="{{ menuActive('admin.budgetdesk.report') }}">
            <a href="{{ route('admin.budgetdesk.report') }}"><i class="bi bi-pie-chart"></i>@lang('Budget vs Actual')</a>
        </li>
        @endif
    </ul>
</li>
@php $rptRoutes = ['admin.reports.customerledger', 'admin.reports.supplierledger', 'admin.reports.receivableageing', 'admin.reports.payableageing', 'admin.reports.collection', 'admin.reports.customersupplier', 'admin.reports.registerreport']; @endphp
<li class="sidebar--menu sidebar--dropdown {{ menuActive($rptRoutes) }}">
    <a href="javascript:;" class="has-arrow">
        <div class="parent-icon"><i class="bi bi-people"></i></div>
        <div class="menu-title">@lang('Buyer & Supplier Reports')</div>
    </a>
    <ul>
        @if (\Illuminate\Support\Facades\Route::has('admin.reports.customerledger'))
        <li class="{{ menuActive('admin.reports.customerledger') }}">
            <a href="{{ route('admin.reports.customerledger') }}"><i class="bi bi-person-vcard"></i>@lang('Customer Ledger')</a>
        </li>
        @endif
        @if (\Illuminate\Support\Facades\Route::has('admin.reports.supplierledger'))
        <li class="{{ menuActive('admin.reports.supplierledger') }}">
            <a href="{{ route('admin.reports.supplierledger') }}"><i class="bi bi-truck"></i>@lang('Supplier Ledger')</a>
        </li>
        @endif
        @if (\Illuminate\Support\Facades\Route::has('admin.reports.receivableageing'))
        <li class="{{ menuActive('admin.reports.receivableageing') }}">
            <a href="{{ route('admin.reports.receivableageing') }}"><i class="bi bi-hourglass-split"></i>@lang('Receivable Ageing')</a>
        </li>
        @endif
        @if (\Illuminate\Support\Facades\Route::has('admin.reports.payableageing'))
        <li class="{{ menuActive('admin.reports.payableageing') }}">
            <a href="{{ route('admin.reports.payableageing') }}"><i class="bi bi-hourglass-bottom"></i>@lang('Payable Ageing')</a>
        </li>
        @endif
        @if (\Illuminate\Support\Facades\Route::has('admin.reports.collection'))
        <li class="{{ menuActive('admin.reports.collection') }}">
            <a href="{{ route('admin.reports.collection') }}"><i class="bi bi-cash-coin"></i>@lang('Sales Collection')</a>
        </li>
        @endif
        @if (\Illuminate\Support\Facades\Route::has('admin.reports.customersupplier'))
        <li class="{{ menuActive('admin.reports.customersupplier') }}">
            <a href="{{ route('admin.reports.customersupplier') . "?filter=this_month" }}"><i class="bi bi-people"></i>@lang('Customer & Supplier Report')</a>
        </li>
        @endif
        @if (\Illuminate\Support\Facades\Route::has('admin.reports.registerreport'))
        <li class="{{ menuActive('admin.reports.registerreport') }}">
            <a href="{{ route('admin.reports.registerreport') . "?filter=this_month" }}"><i class="bi bi-person-lines-fill"></i>@lang('Party Register')</a>
        </li>
        @endif
    </ul>
</li>
@php $rptRoutes = ['admin.finance.orderprofit', 'admin.reports.purchasesell', 'admin.reports.productpurchasereport', 'admin.reports.productsalesreport', 'admin.reports.operatingcost', 'admin.reports.expensereport', 'admin.reports.taxdeduction']; @endphp
<li class="sidebar--menu sidebar--dropdown {{ menuActive($rptRoutes) }}">
    <a href="javascript:;" class="has-arrow">
        <div class="parent-icon"><i class="bi bi-cart3"></i></div>
        <div class="menu-title">@lang('Sales, Purchase & Cost')</div>
    </a>
    <ul>
        @if (\Illuminate\Support\Facades\Route::has('admin.finance.orderprofit'))
        <li class="{{ menuActive('admin.finance.orderprofit') }}">
            <a href="{{ route('admin.finance.orderprofit') }}"><i class="bi bi-graph-up-arrow"></i>@lang('Order Profit')</a>
        </li>
        @endif
        @if (\Illuminate\Support\Facades\Route::has('admin.reports.purchasesell'))
        <li class="{{ menuActive('admin.reports.purchasesell') }}">
            <a href="{{ route('admin.reports.purchasesell') . "?filter=this_month" }}"><i class="bi bi-arrow-left-right"></i>@lang('Purchase & Sale Summary')</a>
        </li>
        @endif
        @if (\Illuminate\Support\Facades\Route::has('admin.reports.productpurchasereport'))
        <li class="{{ menuActive('admin.reports.productpurchasereport') }}">
            <a href="{{ route('admin.reports.productpurchasereport') . "?filter=this_month" }}"><i class="bi bi-bag"></i>@lang('Product Purchase Report')</a>
        </li>
        @endif
        @if (\Illuminate\Support\Facades\Route::has('admin.reports.productsalesreport'))
        <li class="{{ menuActive('admin.reports.productsalesreport') }}">
            <a href="{{ route('admin.reports.productsalesreport') . "?filter=this_month" }}"><i class="bi bi-cart-check"></i>@lang('Product Sales Report')</a>
        </li>
        @endif
        @if (\Illuminate\Support\Facades\Route::has('admin.reports.operatingcost'))
        <li class="{{ menuActive('admin.reports.operatingcost') }}">
            <a href="{{ route('admin.reports.operatingcost') . "?filter=this_month" }}"><i class="bi bi-building-gear"></i>@lang('Operating Cost')</a>
        </li>
        @endif
        @if (\Illuminate\Support\Facades\Route::has('admin.reports.expensereport'))
        <li class="{{ menuActive('admin.reports.expensereport') }}">
            <a href="{{ route('admin.reports.expensereport') . "?filter=this_month" }}"><i class="bi bi-receipt-cutoff"></i>@lang('Expense Report')</a>
        </li>
        @endif
        @if (\Illuminate\Support\Facades\Route::has('admin.reports.taxdeduction'))
        <li class="{{ menuActive('admin.reports.taxdeduction') }}">
            <a href="{{ route('admin.reports.taxdeduction') . "?filter=this_month" }}"><i class="bi bi-receipt"></i>@lang('Tax Deducted at Source')</a>
        </li>
        @endif
    </ul>
</li>
@php $rptRoutes = ['admin.reports.stockreport', 'admin.reports.inventoryvalue', 'admin.reports.stockadjustment', 'admin.inventory.stock', 'admin.inventory.movements']; @endphp
<li class="sidebar--menu sidebar--dropdown {{ menuActive($rptRoutes) }}">
    <a href="javascript:;" class="has-arrow">
        <div class="parent-icon"><i class="bi bi-boxes"></i></div>
        <div class="menu-title">@lang('Stock Reports')</div>
    </a>
    <ul>
        @if (\Illuminate\Support\Facades\Route::has('admin.reports.stockreport'))
        <li class="{{ menuActive('admin.reports.stockreport') }}">
            <a href="{{ route('admin.reports.stockreport') }}"><i class="bi bi-boxes"></i>@lang('Stock Report')</a>
        </li>
        @endif
        @if (\Illuminate\Support\Facades\Route::has('admin.reports.inventoryvalue'))
        <li class="{{ menuActive('admin.reports.inventoryvalue') }}">
            <a href="{{ route('admin.reports.inventoryvalue') }}"><i class="bi bi-box-seam"></i>@lang('Inventory Valuation')</a>
        </li>
        @endif
        @if (\Illuminate\Support\Facades\Route::has('admin.reports.stockadjustment'))
        <li class="{{ menuActive('admin.reports.stockadjustment') }}">
            <a href="{{ route('admin.reports.stockadjustment') . "?filter=this_month" }}"><i class="bi bi-sliders"></i>@lang('Stock Adjustment Report')</a>
        </li>
        @endif
        @if (\Illuminate\Support\Facades\Route::has('admin.inventory.stock'))
        <li class="{{ menuActive('admin.inventory.stock') }}">
            <a href="{{ route('admin.inventory.stock') }}"><i class="bi bi-building"></i>@lang('Stock on Hand (Warehouse)')</a>
        </li>
        @endif
        @if (\Illuminate\Support\Facades\Route::has('admin.inventory.movements'))
        <li class="{{ menuActive('admin.inventory.movements') }}">
            <a href="{{ route('admin.inventory.movements') }}"><i class="bi bi-arrow-down-up"></i>@lang('Stock Movements')</a>
        </li>
        @endif
    </ul>
</li>
@php $rptRoutes = ['admin.hrdesk.custody', 'admin.providentfund.register', 'admin.providentfund.fundstatement']; @endphp
<li class="sidebar--menu sidebar--dropdown {{ menuActive($rptRoutes) }}">
    <a href="javascript:;" class="has-arrow">
        <div class="parent-icon"><i class="bi bi-person-badge"></i></div>
        <div class="menu-title">@lang('People & Asset Reports')</div>
    </a>
    <ul>
        @if (\Illuminate\Support\Facades\Route::has('admin.hrdesk.custody'))
        <li class="{{ menuActive('admin.hrdesk.custody') }}">
            <a href="{{ route('admin.hrdesk.custody') }}"><i class="bi bi-list-check"></i>@lang('Who Holds Which Asset')</a>
        </li>
        @endif
        @if (\Illuminate\Support\Facades\Route::has('admin.providentfund.register'))
        <li class="{{ menuActive('admin.providentfund.register') }}">
            <a href="{{ route('admin.providentfund.register') }}"><i class="bi bi-journal"></i>@lang('PF Register')</a>
        </li>
        @endif
        @if (\Illuminate\Support\Facades\Route::has('admin.providentfund.fundstatement'))
        <li class="{{ menuActive('admin.providentfund.fundstatement') }}">
            <a href="{{ route('admin.providentfund.fundstatement') }}"><i class="bi bi-bank"></i>@lang('PF Fund Statement')</a>
        </li>
        @endif
    </ul>
</li>
