<li
    class="sidebar--menu sidebar--dropdown {{ menuActive(['admin.reports*', 'admin.reports*', 'admin.reports']) }}">
    <a href="javascript:;" class="has-arrow">
        <div class="parent-icon"><i class="bi bi-bar-chart"></i>
        </div>
        <div class="menu-title">@lang('Reports')</div>
    </a>
    <ul>
        <li class="{{ menuActive('admin.asset.index') }}">
            <a href="{{ route('admin.asset.index') }}"><i class="fa fa-list"></i>@lang('Asset')</a>
        </li>
        <li class="{{ menuActive('admin.reports.collection') }}">
            <a href="{{ route('admin.reports.collection') }}"><i class="bi bi-cash-coin"></i>@lang('Sales Collection')</a>
        </li>
        <li class="{{ menuActive('admin.reports.customerledger') }}">
            <a href="{{ route('admin.reports.customerledger') }}"><i class="bi bi-person-vcard"></i>@lang('Customer Ledger')</a>
        </li>
        <li class="{{ menuActive('admin.reports.supplierledger') }}">
            <a href="{{ route('admin.reports.supplierledger') }}"><i class="bi bi-truck"></i>@lang('Supplier Ledger')</a>
        </li>
        <li class="{{ menuActive('admin.reports.receivableageing') }}">
            <a href="{{ route('admin.reports.receivableageing') }}"><i class="bi bi-hourglass-split"></i>@lang('Receivable Ageing')</a>
        </li>
        <li class="{{ menuActive('admin.reports.payableageing') }}">
            <a href="{{ route('admin.reports.payableageing') }}"><i class="bi bi-hourglass-bottom"></i>@lang('Payable Ageing')</a>
        </li>
        <li class="{{ menuActive('admin.reports.taxdeduction') }}">
            <a href="{{ route('admin.reports.taxdeduction') . "?filter=this_month" }}"><i
                    class="bi bi-receipt"></i>@lang('Tax Deducted at Source')</a>
        </li>
        <li class="{{ menuActive('admin.reports.cashregister') }}">
            <a href="{{ route('admin.reports.cashregister') . "?filter=this_month" }}"><i
                    class="bi bi-cash-stack"></i>@lang('Cash Register')</a>
        </li>
        <li class="{{ menuActive('admin.reports.operatingcost') }}">
            <a href="{{ route('admin.reports.operatingcost') . "?filter=this_month" }}"><i
                    class="bi bi-cash-stack"></i>@lang('Operating Cost')</a>
        </li>
        <li class="{{ menuActive('admin.reports.ratios') }}">
            <a href="{{ route('admin.reports.ratios') . "?filter=this_month" }}"><i
                    class="bi bi-speedometer2"></i>@lang('Financial Ratios')</a>
        </li>
        <li class="{{ menuActive('admin.reports.inventoryvalue') }}">
            <a href="{{ route('admin.reports.inventoryvalue') . "?filter=this_month" }}"><i
                    class="bi bi-box-seam"></i>@lang('Inventory Valuation')</a>
        </li>
        <li class="{{ menuActive('admin.reports.balancesheet') }}">
            <a href="{{ route('admin.reports.balancesheet') . "?filter=this_month" }}"><i
                    class="bi bi-clipboard-data"></i>@lang('Balance Sheet')</a>
        </li>
        <li class="{{ menuActive('admin.reports.incomestatement') }}">
            <a href="{{ route('admin.reports.incomestatement') . "?filter=this_month" }}"><i
                    class="bi bi-file-earmark-bar-graph"></i>@lang('Income Statement')</a>
        </li>
        <li class="{{ menuActive('admin.reports.cashflow') }}">
            <a href="{{ route('admin.reports.cashflow') . "?filter=this_month" }}"><i class="bi bi-arrow-left-right"></i>@lang('Cash Flow')</a>
        </li>
        <li class="{{ menuActive('admin.reports.generalledger') }}">
            <a href="{{ route('admin.reports.generalledger') }}"><i class="bi bi-journal-text"></i>@lang('General Ledger')</a>
        </li>
        <li class="{{ menuActive('admin.reports.trialbalance') }}">
            <a href="{{ route('admin.reports.trialbalance') . "?filter=this_month" }}"><i
                    class="bi bi-list-columns-reverse"></i>@lang('Trial Balance')</a>
        </li>
        <li class="{{ menuActive('admin.reports.profitloss') }}">
            <a href="{{ route('admin.reports.profitloss') . "?filter=this_month" }}"><i
                    class="bi bi-plus-square"></i>@lang('Profit / Loss Report')</a>
        </li>
        <li class="{{ menuActive('admin.reports.purchasesell') }}">
            <a href="{{ route('admin.reports.purchasesell') . "?filter=this_month" }}"><i
                    class="bi bi-plus-square"></i>@lang('Purchase Sell')</a>
        </li>
        <li class="{{ menuActive('admin.reports.customersupplier') }}">
            <a href="{{ route('admin.reports.customersupplier') . "?filter=this_month" }}"><i
                    class="bi bi-plus-square"></i>@lang('Customer / Supplier Report')</a>
        </li>
        <li class="{{ menuActive('admin.reports.stockreport') }}">
            <a href="{{ route('admin.reports.stockreport') . "?filter=this_month" }}"><i
                    class="bi bi-plus-square"></i>@lang('Stock Report')</a>
        </li>
        <li class="{{ menuActive('admin.reports.stockadjustment') }}">
            <a href="{{ route('admin.reports.stockadjustment') . "?filter=this_month" }}"><i
                    class="bi bi-plus-square"></i>@lang('Stock Adjustment Report')</a>
        </li>
        <li class="{{ menuActive('admin.reports.productpurchasereport') }}">
            <a href="{{ route('admin.reports.productpurchasereport') . "?filter=this_month" }}"><i
                    class="bi bi-plus-square"></i>@lang('Product Purchase Report')</a>
        </li>
        <li class="{{ menuActive('admin.reports.productsalesreport') }}">
            <a href="{{ route('admin.reports.productsalesreport') . "?filter=this_month" }}"><i
                    class="bi bi-plus-square"></i>@lang('Product Sales Report')</a>
        </li>
{{--
        <li class="{{ menuActive('admin.reports.expensereport') }}">
            <a href="{{ route('admin.reports.expensereport') . "?filter=this_month" }}"><i
                    class="bi bi-plus-square"></i>@lang('Expense Report')</a>
        </li> --}}

        <li class="{{ menuActive('admin.reports.registerreport') }}">
            <a href="{{ route('admin.reports.registerreport') . "?filter=this_month" }}"><i
                    class="bi bi-plus-square"></i>@lang('Register Report')</a>
        </li>
    </ul>
</li>
