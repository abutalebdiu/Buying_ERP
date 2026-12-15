{{--
    Admin navigation.

    Rearranged 2026-12-15 by workflow, in the order the work happens:
    Home, Buyers & Sales, Product & Costing, Orders, Sourcing & Production,
    Quality, Shipment, LC & Bank, Money In, Warehouse & Purchase,
    Accounts & Finance, People, Reports, Setup, Administration, Website.

    Old screens sit in the section they belong to, next to the new ones.
    Screens made by `php artisan erp:make-crud` come from
    resources/menus/erp_crud_menu.php through partials/sidenav_crud, picked
    by group label. Lists used in forms (colours, sizes, defect codes ...)
    are under Setup. Child records (party contacts/addresses/bank accounts,
    RFQ quotes, PO lines, claim lines) are opened from their parent page,
    so they have no menu of their own. No page was removed and no
    permission changed.

    The box at the top filters the menu as you type.

    Structure is metisMenu's: .sidebar--dropdown + a.has-arrow + a nested <ul>.
--}}
<aside class="sidebar-wrapper" data-simplebar="true">
    <div class="sidebar-header">
        <div>
            <div>
                <img src="{{ siteLogo() }}" alt="{{ gs('site_name') }}" style="width:70%">
            </div>
        </div>
        <div class="toggle-icon ms-auto">
            <i class="bi bi-list"></i>
        </div>
    </div>

    <div class="erp-menu-search px-3 pt-2 pb-1">
        <div class="input-group input-group-sm">
            <span class="input-group-text"><i class="bi bi-search"></i></span>
            <input type="search" id="erpMenuSearch" class="form-control" autocomplete="off"
                   placeholder="@lang('Find a menu…')" aria-label="@lang('Find a menu')">
        </div>
        <div id="erpMenuNoMatch" class="small text-muted px-1 pt-2 d-none">@lang('No menu matches.')</div>
    </div>

    <ul class="metismenu sidebar__menu-main" id="menu">

        {{-- ---------------------------------------------------------------- --}}
        <li class="sidebar--menu {{ menuActive('admin.dashboard') }}">
            <a href="{{ route('admin.dashboard') }}">
                <div class="parent-icon"><i class="bi bi-speedometer2"></i></div>
                <div class="menu-title">@lang('Dashboard')</div>
            </a>
        </li>
        <li class="sidebar--menu {{ menuActive('admin.myapprovals.index') }}">
            <a href="{{ route('admin.myapprovals.index') }}">
                <div class="parent-icon"><i class="bi bi-check2-square"></i></div>
                <div class="menu-title">@lang('My Approvals')</div>
            </a>
        </li>

        <li class="menu-label">@lang('Buyers & Sales')</li>

        @include('admin.partials.sidenav_crud', ['only' => ['Party & CRM']])
        <li class="sidebar--menu sidebar--dropdown {{ menuActive('admin.customers.*') }}">
            <a class="has-arrow" href="javascript:;">
                <div class="parent-icon"><i class="bi bi-person-badge"></i></div>
                <div class="menu-title">@lang('Customers')</div>
            </a>
            <ul>
                <li class="{{ menuActive('admin.customers.all') }}">
                    <a href="{{ route('admin.customers.all') }}"><i class="bi bi-people"></i>@lang('All Customers')</a>
                </li>
                {{-- These screens existed but nothing linked them --}}
                <li class="{{ menuActive('admin.customers.active') }}">
                    <a href="{{ route('admin.customers.active') }}"><i class="bi bi-check-circle"></i>@lang('Active Customers')</a>
                </li>
                <li class="{{ menuActive('admin.customers.banned') }}">
                    <a href="{{ route('admin.customers.banned') }}"><i class="bi bi-slash-circle"></i>@lang('Banned Customers')</a>
                </li>
            </ul>
        </li>
        <li class="sidebar--menu sidebar--dropdown {{ menuActive('admin.suppliers.*') }}">
            <a class="has-arrow" href="javascript:;">
                <div class="parent-icon"><i class="bi bi-truck"></i></div>
                <div class="menu-title">@lang('Suppliers')</div>
            </a>
            <ul>
                <li class="{{ menuActive('admin.suppliers.all') }}">
                    <a href="{{ route('admin.suppliers.all') }}"><i class="bi bi-people"></i>@lang('All Suppliers')</a>
                </li>
                <li class="{{ menuActive('admin.suppliers.active') }}">
                    <a href="{{ route('admin.suppliers.active') }}"><i class="bi bi-check-circle"></i>@lang('Active Suppliers')</a>
                </li>
                <li class="{{ menuActive('admin.suppliers.banned') }}">
                    <a href="{{ route('admin.suppliers.banned') }}"><i class="bi bi-slash-circle"></i>@lang('Banned Suppliers')</a>
                </li>
            </ul>
        </li>
        {{-- The work goes Inquiry → Cost Sheet → Price Offer (Product & Costing) → Order (Order Board) → RFQ/PO.
             Requisitions and the old sale order screens are local-sale steps; they show only when the
             Finance Desk setting takes orders the old way (App\Support\OldSales). --}}
        @if (\App\Support\OldSales::open())
        <li class="sidebar--menu sidebar--dropdown {{ menuActive('admin.requisition*') }}">
            <a class="has-arrow" href="javascript:;">
                <div class="parent-icon"><i class="bi bi-clipboard-check"></i></div>
                <div class="menu-title">@lang('Requisitions')</div>
            </a>
            <ul>
                {{-- In the order of the working day --}}
                <li class="{{ menuActive('admin.requisition.create') }}">
                    <a href="{{ route('admin.requisition.create') }}"><i class="bi bi-plus-circle"></i>@lang('New Requisition')</a>
                </li>
                <li class="{{ menuActive('admin.requisition.index') }}">
                    <a href="{{ route('admin.requisition.index') }}"><i class="bi bi-list-ul"></i>@lang('Requisition List')</a>
                </li>
                <li class="{{ menuActive('admin.requisition.pending') }}">
                    <a href="{{ route('admin.requisition.pending') }}"><i class="bi bi-arrow-return-left"></i>@lang('Pending Return')</a>
                </li>
                <li class="{{ menuActive('admin.requisition.report') }}">
                    <a href="{{ route('admin.requisition.report') }}"><i class="bi bi-bar-chart"></i>@lang('Sale & Return Report')</a>
                </li>
            </ul>
        </li>
        @endif

        <li class="menu-label">@lang('Product & Costing')</li>

        @include('admin.partials.sidenav_crud', ['only' => ['Product & Sample', 'Costing & Commission']])
        <li class="sidebar--menu sidebar--dropdown {{ menuActive(['admin.product.*', 'admin.productcategory*', 'admin.productbrand*']) }}">
            <a class="has-arrow" href="javascript:;">
                <div class="parent-icon"><i class="bi bi-box-seam"></i></div>
                <div class="menu-title">@lang('Products')</div>
            </a>
            <ul>
                <li class="{{ menuActive('admin.product.index') }}">
                    <a href="{{ route('admin.product.index') }}"><i class="bi bi-box"></i>@lang('Products')</a>
                </li>
                <li class="{{ menuActive('admin.productcategory.index') }}">
                    <a href="{{ route('admin.productcategory.index') }}"><i class="bi bi-tags"></i>@lang('Categories')</a>
                </li>
                <li class="{{ menuActive('admin.productbrand.index') }}">
                    <a href="{{ route('admin.productbrand.index') }}"><i class="bi bi-award"></i>@lang('Brands')</a>
                </li>
            </ul>
        </li>

        <li class="menu-label">@lang('Orders')</li>

        @include('admin.partials.sidenav_crud', ['only' => ['Merchandising']])
        @if (\App\Support\OldSales::open())
        <li class="sidebar--menu sidebar--dropdown {{ menuActive(['admin.order*', 'admin.orderpayment*', 'admin.orderreturn*']) }}">
            <a class="has-arrow" href="javascript:;">
                <div class="parent-icon"><i class="bi bi-cart-check"></i></div>
                <div class="menu-title">@lang('Sale Orders')</div>
            </a>
            <ul>
                <li class="{{ menuActive('admin.order.create') }}">
                    <a href="{{ route('admin.order.create') }}"><i class="bi bi-plus-circle"></i>@lang('New Order')</a>
                </li>
                <li class="{{ menuActive('admin.order.index') }}">
                    <a href="{{ route('admin.order.index') }}"><i class="bi bi-list-ul"></i>@lang('Order List')</a>
                </li>
                <li class="{{ menuActive('admin.orderpayment.index') }}">
                    <a href="{{ route('admin.orderpayment.index') }}"><i class="bi bi-cash-coin"></i>@lang('Order Payment')</a>
                </li>
                <li class="{{ menuActive('admin.orderreturn.index') }}">
                    <a href="{{ route('admin.orderreturn.index') }}"><i class="bi bi-arrow-counterclockwise"></i>@lang('Order Return')</a>
                </li>
                <li class="{{ menuActive('admin.orderreturnpayment.index') }}">
                    <a href="{{ route('admin.orderreturnpayment.index') }}"><i class="bi bi-cash-stack"></i>@lang('Order Return Payment')</a>
                </li>
            </ul>
        </li>
        @endif

        @if (! \App\Support\OldSales::open() && ($oldSaleLists = \App\Support\OldSales::listsWithRecords()))
            {{-- Records entered on the closed local-sale screens, to look at only. --}}
            <li class="sidebar--menu sidebar--dropdown {{ menuActive(['admin.requisition*', 'admin.orderpayment*', 'admin.orderreturn*']) }}">
                <a class="has-arrow" href="javascript:;">
                    <div class="parent-icon"><i class="bi bi-archive"></i></div>
                    <div class="menu-title">@lang('Old Local Sales')</div>
                </a>
                <ul>
                    @foreach ($oldSaleLists as $route => $label)
                        <li class="{{ menuActive($route) }}"><a href="{{ route($route) }}"><i class="bi bi-list-ul"></i>{{ __($label) }}</a></li>
                    @endforeach
                </ul>
            </li>
        @endif

        <li class="menu-label">@lang('Sourcing & Production')</li>

        @include('admin.partials.sidenav_crud', ['only' => ['Sourcing & Production']])

        <li class="menu-label">@lang('Quality')</li>
        @if (adminCan('admin.floor.index'))
            <li class="sidebar--menu {{ menuActive('admin.floor.*') }}">
                <a href="{{ route('admin.floor.index') }}">
                    <div class="parent-icon"><i class="bi bi-phone"></i></div>
                    <div class="menu-title">@lang('On the Floor')</div>
                </a>
            </li>
        @endif

        @include('admin.partials.sidenav_crud', ['only' => ['QC & Compliance']])

        <li class="menu-label">@lang('Shipment')</li>

        @include('admin.partials.sidenav_crud', ['only' => ['Export Documents & Customs', 'Logistics & Tracking']])

        <li class="menu-label">@lang('LC & Bank')</li>

        @include('admin.partials.sidenav_crud', ['only' => ['LC & Banking']])

        <li class="menu-label">@lang('Money In')</li>

        @include('admin.partials.sidenav_crud', ['only' => ['Commission & Export Money', 'Claims & Notes']])
        <li class="sidebar--menu sidebar--dropdown {{ menuActive('admin.serviceinvoice*') }}">
            <a class="has-arrow" href="javascript:;">
                <div class="parent-icon"><i class="bi bi-tools"></i></div>
                <div class="menu-title">@lang('Services')</div>
            </a>
            <ul>
                <li class="{{ menuActive('admin.serviceinvoice.index') }}">
                    <a href="{{ route('admin.serviceinvoice.index') }}"><i class="bi bi-receipt"></i>@lang('Service Invoice')</a>
                </li>
                <li class="{{ menuActive('admin.serviceinvoicepayment.index') }}">
                    <a href="{{ route('admin.serviceinvoicepayment.index') }}"><i class="bi bi-cash-coin"></i>@lang('Service Payment')</a>
                </li>
            </ul>
        </li>

        <li class="menu-label">@lang('Warehouse & Purchase')</li>

        @include('admin.partials.sidenav_crud', ['only' => ['Inventory & Warehouse']])
        <li class="sidebar--menu sidebar--dropdown {{ menuActive(['admin.purchase*', 'admin.ordersupplierpayment*', 'admin.purchasereturn*']) }}">
            <a class="has-arrow" href="javascript:;">
                <div class="parent-icon"><i class="bi bi-bag-plus"></i></div>
                <div class="menu-title">@lang('Purchases')</div>
            </a>
            <ul>
                <li class="{{ menuActive('admin.purchase.create') }}">
                    <a href="{{ route('admin.purchase.create') }}"><i class="bi bi-plus-circle"></i>@lang('New Purchase')</a>
                </li>
                <li class="{{ menuActive('admin.purchase.index') }}">
                    <a href="{{ route('admin.purchase.index') }}"><i class="bi bi-list-ul"></i>@lang('Purchase List')</a>
                </li>
                <li class="{{ menuActive('admin.ordersupplierpayment.index') }}">
                    <a href="{{ route('admin.ordersupplierpayment.index') }}"><i class="bi bi-cash-coin"></i>@lang('Supplier Payment')</a>
                </li>
                <li class="{{ menuActive('admin.purchasereturn.index') }}">
                    <a href="{{ route('admin.purchasereturn.index') }}"><i class="bi bi-arrow-counterclockwise"></i>@lang('Purchase Return')</a>
                </li>
                <li class="{{ menuActive('admin.purchasereturnpayment.index') }}">
                    <a href="{{ route('admin.purchasereturnpayment.index') }}"><i class="bi bi-cash-stack"></i>@lang('Purchase Return Payment')</a>
                </li>
            </ul>
        </li>
        <li class="sidebar--menu sidebar--dropdown {{ menuActive(['admin.warehouse*', 'admin.stock*', 'admin.productstock*', 'admin.productdamage*']) }}">
            <a class="has-arrow" href="javascript:;">
                <div class="parent-icon"><i class="bi bi-shop"></i></div>
                <div class="menu-title">@lang('Warehouse & Stock')</div>
            </a>
            <ul>
                <li class="{{ menuActive('admin.warehouse.index') }}">
                    <a href="{{ route('admin.warehouse.index') }}"><i class="bi bi-building"></i>@lang('Warehouses')</a>
                </li>
                <li class="{{ menuActive('admin.stock.index') }}">
                    <a href="{{ route('admin.stock.index') }}"><i class="bi bi-archive"></i>@lang('Stocks')</a>
                </li>
                <li class="{{ menuActive('admin.productstock.index') }}">
                    <a href="{{ route('admin.productstock.index') }}"><i class="bi bi-box-arrow-in-down"></i>@lang('Product Stock')</a>
                </li>
                <li class="{{ menuActive('admin.productdamage.index') }}">
                    <a href="{{ route('admin.productdamage.index') }}"><i class="bi bi-exclamation-octagon"></i>@lang('Product Damage')</a>
                </li>
            </ul>
        </li>

        <li class="menu-label">@lang('Accounts & Finance')</li>

        {{--
            Split in two — step 7 of docs/service-and-banking-plan.md.

            One "Accounts" dropdown held fourteen items, mixing the screens
            somebody opens every day (deposit, withdrawal, transfer, cheques,
            the cash book) with the ones opened once a month or once a year
            (chart of accounts, financial years, year end, depreciation). So
            the daily ones are here and the periodic ones are under
            "Accounting", further down where they are looked for.
        --}}
        <li class="sidebar--menu sidebar--dropdown {{ menuActive(['admin.account.*', 'admin.accounttransfer*', 'admin.deposit.*', 'admin.withdrawal*', 'admin.cheque*', 'admin.reconciliation*', 'admin.transactionhistory*']) }}">
            <a class="has-arrow" href="javascript:;">
                <div class="parent-icon"><i class="bi bi-bank"></i></div>
                <div class="menu-title">@lang('Cash & Bank')</div>
                @if ($chequesOpen = \App\Lib\Cheques::installed() ? \App\Models\Account\Cheque::open()->count() : 0)
                    <span class="badge bg-warning text-dark ms-auto">{{ $chequesOpen }}</span>
                @endif
            </a>
            <ul>
                <li class="{{ menuActive('admin.account.index') }}">
                    <a href="{{ route('admin.account.index') }}"><i class="bi bi-wallet2"></i>@lang('Accounts')</a>
                </li>
                <li class="{{ menuActive('admin.deposit.index') }}">
                    <a href="{{ route('admin.deposit.index') }}"><i class="bi bi-box-arrow-in-down"></i>@lang('Deposit')</a>
                </li>
                <li class="{{ menuActive('admin.withdrawal.index') }}">
                    <a href="{{ route('admin.withdrawal.index') }}"><i class="bi bi-box-arrow-up"></i>@lang('Withdrawal')</a>
                </li>
                <li class="{{ menuActive('admin.accounttransfer.index') }}">
                    <a href="{{ route('admin.accounttransfer.index') }}"><i class="bi bi-arrow-left-right"></i>@lang('Balance Transfer')</a>
                </li>
                <li class="{{ menuActive('admin.cheque.index') }}">
                    <a href="{{ route('admin.cheque.index') }}"><i class="bi bi-cash-stack"></i>@lang('Cheque Register')
                        @if ($chequesOpen)
                            <span class="badge bg-warning text-dark ms-1">{{ $chequesOpen }}</span>
                        @endif
                    </a>
                </li>
                <li class="{{ menuActive('admin.reconciliation.index') }}">
                    <a href="{{ route('admin.reconciliation.index') }}"><i class="bi bi-list-check"></i>@lang('Bank Reconciliation')</a>
                </li>
                <li class="{{ menuActive('admin.transactionhistory.index') }}">
                    <a href="{{ route('admin.transactionhistory.index') }}"><i class="bi bi-clock-history"></i>@lang('Cash Book')</a>
                </li>
            </ul>
        </li>
        <li class="sidebar--menu sidebar--dropdown {{ menuActive(['admin.officialloan*', 'admin.customerloan*']) }}">
            <a class="has-arrow" href="javascript:;">
                <div class="parent-icon"><i class="bi bi-cash-stack"></i></div>
                <div class="menu-title">@lang('Loans')</div>
            </a>
            <ul>
                <li class="{{ menuActive('admin.officialloan.index') }}">
                    <a href="{{ route('admin.officialloan.index') }}"><i class="bi bi-briefcase"></i>@lang('Official Loan')</a>
                </li>
                <li class="{{ menuActive('admin.officialloanpayment.index') }}">
                    <a href="{{ route('admin.officialloanpayment.index') }}"><i class="bi bi-cash-coin"></i>@lang('Official Loan Payment')</a>
                </li>
                <li class="{{ menuActive('admin.customerloan.index') }}">
                    <a href="{{ route('admin.customerloan.index') }}"><i class="bi bi-person-lines-fill"></i>@lang('Customer Loan')</a>
                </li>
                <li class="{{ menuActive('admin.customerloanpayment.index') }}">
                    <a href="{{ route('admin.customerloanpayment.index') }}"><i class="bi bi-cash-coin"></i>@lang('Customer Loan Payment')</a>
                </li>
            </ul>
        </li>
        <li class="sidebar--menu sidebar--dropdown {{ menuActive(['admin.customeradvance*', 'admin.supplieradvance*', 'admin.customerduepayment*', 'admin.supplierduepayment*', 'admin.customersettlement*', 'admin.suppliersettlement*']) }}">
            <a class="has-arrow" href="javascript:;">
                <div class="parent-icon"><i class="bi bi-arrow-left-right"></i></div>
                <div class="menu-title">@lang('Advances & Dues')</div>
            </a>
            <ul>
                <li class="{{ menuActive('admin.customeradvance.index') }}">
                    <a href="{{ route('admin.customeradvance.index') }}"><i class="bi bi-person-up"></i>@lang('Customer Advance')</a>
                </li>
                <li class="{{ menuActive('admin.supplieradvance.index') }}">
                    <a href="{{ route('admin.supplieradvance.index') }}"><i class="bi bi-truck"></i>@lang('Supplier Advance')</a>
                </li>
                <li class="{{ menuActive('admin.customerduepayment.index') }}">
                    <a href="{{ route('admin.customerduepayment.index') }}"><i class="bi bi-person-check"></i>@lang('Customer Due Payment')</a>
                </li>
                <li class="{{ menuActive('admin.supplierduepayment.index') }}">
                    <a href="{{ route('admin.supplierduepayment.index') }}"><i class="bi bi-truck-flatbed"></i>@lang('Supplier Due Payment')</a>
                </li>
                <li class="{{ menuActive('admin.customersettlement*') }}">
                    <a href="{{ route('admin.customersettlement.index') }}"><i class="bi bi-person-gear"></i>@lang('Customer Settlement')</a>
                </li>
                <li class="{{ menuActive('admin.suppliersettlement*') }}">
                    <a href="{{ route('admin.suppliersettlement.index') }}"><i class="bi bi-gear-wide"></i>@lang('Supplier Settlement')</a>
                </li>
            </ul>
        </li>
        <li class="sidebar--menu sidebar--dropdown {{ menuActive(['admin.expense*', 'admin.cashadvance*', 'admin.depositcashadvance*', 'admin.returncashadvance*']) }}">
            <a class="has-arrow" href="javascript:;">
                <div class="parent-icon"><i class="bi bi-receipt-cutoff"></i></div>
                <div class="menu-title">@lang('Expenses')</div>
            </a>
            <ul>
                <li class="{{ menuActive('admin.expense.index') }}">
                    <a href="{{ route('admin.expense.index') }}"><i class="bi bi-list-ul"></i>@lang('All Expenses')</a>
                </li>
                <li class="{{ menuActive('admin.expensecategory.index') }}">
                    <a href="{{ route('admin.expensecategory.index') }}"><i class="bi bi-tags"></i>@lang('Expense Categories')</a>
                </li>
                <li class="{{ menuActive('admin.expensepaymenthistory.index') }}">
                    <a href="{{ route('admin.expensepaymenthistory.index') }}"><i class="bi bi-cash-coin"></i>@lang('Expense Payment')</a>
                </li>
                <li class="{{ menuActive('admin.cashadvance.index') }}">
                    <a href="{{ route('admin.cashadvance.index') }}"><i class="bi bi-wallet2"></i>@lang('Cash Advances')</a>
                </li>
                <li class="{{ menuActive('admin.depositcashadvance.index') }}">
                    <a href="{{ route('admin.depositcashadvance.index') }}"><i class="bi bi-box-arrow-in-down"></i>@lang('Deposit Cash Advance')</a>
                </li>
                <li class="{{ menuActive('admin.returncashadvance.index') }}">
                    <a href="{{ route('admin.returncashadvance.index') }}"><i class="bi bi-arrow-counterclockwise"></i>@lang('Return Cash Advance')</a>
                </li>
            </ul>
        </li>
        @include('admin.partials.sidenav_crud', ['only' => ['Finance & Accounting', 'Budget & Treasury']])

        <li class="sidebar--menu sidebar--dropdown {{ menuActive(['admin.ledger.*', 'admin.journal*', 'admin.financialyear*', 'admin.yearend*', 'admin.depreciation*', 'admin.paymentmethod*', 'admin.moduletype*']) }}">
            <a class="has-arrow" href="javascript:;">
                <div class="parent-icon"><i class="bi bi-journals"></i></div>
                <div class="menu-title">@lang('The Books')</div>
            </a>
            <ul>
                <li class="{{ menuActive('admin.ledger.index') }}">
                    <a href="{{ route('admin.ledger.index') }}"><i class="bi bi-diagram-3"></i>@lang('Chart of Accounts')</a>
                </li>
                <li class="{{ menuActive('admin.journal.index') }}">
                    <a href="{{ route('admin.journal.index') }}"><i class="bi bi-journal-text"></i>@lang('Journal')</a>
                </li>
                <li class="{{ menuActive('admin.financialyear.index') }}">
                    <a href="{{ route('admin.financialyear.index') }}"><i class="bi bi-calendar-range"></i>@lang('Financial Years')</a>
                </li>
                <li class="{{ menuActive('admin.yearend.index') }}">
                    <a href="{{ route('admin.yearend.index') }}"><i class="bi bi-lock"></i>@lang('Year End Closing')</a>
                </li>
                <li class="{{ menuActive('admin.depreciation.index') }}">
                    <a href="{{ route('admin.depreciation.index') }}"><i class="bi bi-buildings"></i>@lang('Depreciation')</a>
                </li>
                <li class="{{ menuActive('admin.paymentmethod.index') }}">
                    <a href="{{ route('admin.paymentmethod.index') }}"><i class="bi bi-credit-card"></i>@lang('Payment Methods')</a>
                </li>
                <li class="{{ menuActive('admin.moduletype.index') }}">
                    <a href="{{ route('admin.moduletype.index') }}"><i class="bi bi-diagram-2"></i>@lang('Module Type')</a>
                </li>
            </ul>
        </li>

        <li class="menu-label">@lang('People')</li>

        <li class="{{ menuActive('admin.employeerequest*') }}">
            <a href="{{ route('admin.employeerequest.index') }}">
                <div class="parent-icon"><i class="bi bi-inbox"></i></div>
                <div class="menu-title">@lang('Employee Requests')</div>
                @if ($pendingApprovalsTotal)
                    <span class="badge bg-danger ms-auto">{{ $pendingApprovalsTotal }}</span>
                @endif
            </a>
        </li>
        <li class="sidebar--menu sidebar--dropdown {{ menuActive(['admin.employee.*', 'admin.department.*', 'admin.attendance.*']) }}">
            <a class="has-arrow" href="javascript:;">
                <div class="parent-icon"><i class="bi bi-person-workspace"></i></div>
                <div class="menu-title">@lang('Employees')</div>
            </a>
            <ul>
                <li class="{{ menuActive('admin.employee.index') }}">
                    <a href="{{ route('admin.employee.index') }}"><i class="bi bi-people"></i>@lang('Employees')</a>
                </li>
                <li class="{{ menuActive('admin.department.index') }}">
                    <a href="{{ route('admin.department.index') }}"><i class="bi bi-diagram-3"></i>@lang('Departments')</a>
                </li>
                <li class="{{ menuActive('admin.attendance.index') }}">
                    {{-- was "Attenance List" --}}
                    <a href="{{ route('admin.attendance.index') }}"><i class="bi bi-calendar-check"></i>@lang('Attendance')</a>
                </li>
            </ul>
        </li>
        <li class="sidebar--menu sidebar--dropdown {{ menuActive(['admin.salary*', 'admin.loan.*', 'admin.loanreturn*', 'admin.conveyanceallowance*', 'admin.arrearsalary*', 'admin.overtimeallowance*', 'admin.payslip*']) }}">
            <a class="has-arrow" href="javascript:;">
                <div class="parent-icon"><i class="bi bi-wallet"></i></div>
                <div class="menu-title">@lang('Payroll')</div>
            </a>
            <ul>
                <li class="{{ menuActive('admin.salarytype.index') }}">
                    <a href="{{ route('admin.salarytype.index') }}"><i class="bi bi-tags"></i>@lang('Salary Type')</a>
                </li>
                <li class="{{ menuActive('admin.salarygenerate.index') }}">
                    <a href="{{ route('admin.salarygenerate.index') }}"><i class="bi bi-gear-wide-connected"></i>@lang('Salary Process')</a>
                </li>
                <li class="{{ menuActive('admin.salarypaymenthistory.index') }}">
                    <a href="{{ route('admin.salarypaymenthistory.index') }}"><i class="bi bi-cash-coin"></i>@lang('Salary Payment')</a>
                </li>
                <li class="{{ menuActive('admin.payslip.index') }}">
                    <a href="{{ route('admin.payslip.index') }}"><i class="bi bi-printer"></i>@lang('Payslip')</a>
                </li>
                <li class="{{ menuActive('admin.salaryincrement.index') }}">
                    <a href="{{ route('admin.salaryincrement.index') }}"><i class="bi bi-graph-up-arrow"></i>@lang('Salary Increment')</a>
                </li>
                <li class="{{ menuActive('admin.salaryadvance.index') }}">
                    <a href="{{ route('admin.salaryadvance.index') }}"><i class="bi bi-fast-forward-circle"></i>@lang('Advance Salary')</a>
                </li>
                <li class="{{ menuActive('admin.arrearsalary.index') }}">
                    <a href="{{ route('admin.arrearsalary.index') }}"><i class="bi bi-clock-history"></i>@lang('Arrear Salary')</a>
                </li>
                <li class="{{ menuActive('admin.overtimeallowance.index') }}">
                    <a href="{{ route('admin.overtimeallowance.index') }}"><i class="bi bi-alarm"></i>@lang('Over Time Allowance')</a>
                </li>
                <li class="{{ menuActive('admin.salarybonussetup.index') }}">
                    <a href="{{ route('admin.salarybonussetup.index') }}"><i class="bi bi-gift"></i>@lang('Bonus Setup')</a>
                </li>
                <li class="{{ menuActive('admin.salarydeduction.index') }}">
                    <a href="{{ route('admin.salarydeduction.index') }}"><i class="bi bi-dash-circle"></i>@lang('Salary Deduction')</a>
                </li>
                <li class="{{ menuActive('admin.loan.index') }}">
                    <a href="{{ route('admin.loan.index') }}"><i class="bi bi-cash-stack"></i>@lang('Employee Loans')</a>
                </li>
                <li class="{{ menuActive('admin.loanreturn.index') }}">
                    <a href="{{ route('admin.loanreturn.index') }}"><i class="bi bi-arrow-return-left"></i>@lang('Loan Return')</a>
                </li>
                <li class="{{ menuActive('admin.conveyanceallowance.index') }}">
                    <a href="{{ route('admin.conveyanceallowance.index') }}"><i class="bi bi-signpost-2"></i>@lang('Conveyance Allowance')</a>
                </li>
                <li class="{{ menuActive('admin.conveyanceallowancepayment.index') }}">
                    <a href="{{ route('admin.conveyanceallowancepayment.index') }}"><i class="bi bi-cash-coin"></i>@lang('Conveyance Payment')</a>
                </li>
            </ul>
        </li>
        <li class="sidebar--menu sidebar--dropdown {{ menuActive('admin.providentfund*') }}">
            <a class="has-arrow" href="javascript:;">
                <div class="parent-icon"><i class="bi bi-safe"></i></div>
                <div class="menu-title">@lang('Provident Fund')</div>
            </a>
            <ul>
                <li class="{{ menuActive('admin.providentfund.members') }}">
                    <a href="{{ route('admin.providentfund.members') }}"><i class="bi bi-people"></i>@lang('Members')</a>
                </li>
                <li class="{{ menuActive('admin.providentfund.fundstatement') }}">
                    <a href="{{ route('admin.providentfund.fundstatement') }}"><i class="bi bi-piggy-bank"></i>@lang('Fund Statement')</a>
                </li>
                @if (adminCan('admin.providentfund.register'))
                    <li class="{{ menuActive('admin.providentfund.register') }}">
                        <a href="{{ route('admin.providentfund.register') }}"><i class="bi bi-calendar3"></i>@lang('Contribution Register')</a>
                    </li>
                @endif
                @if (adminCan('admin.providentfund.reconciliation'))
                    <li class="{{ menuActive('admin.providentfund.reconciliation') }}">
                        <a href="{{ route('admin.providentfund.reconciliation') }}"><i class="bi bi-check2-square"></i>@lang('Control Account')</a>
                    </li>
                @endif
                <li class="{{ menuActive('admin.providentfund.index') }}">
                    <a href="{{ route('admin.providentfund.index') }}"><i class="bi bi-journal-text"></i>@lang('Fund Ledger')</a>
                </li>
                <li class="{{ menuActive('admin.providentfund.opening') }}">
                    <a href="{{ route('admin.providentfund.opening') }}"><i class="bi bi-box-arrow-in-down"></i>@lang('Opening Balance')</a>
                </li>
                <li class="{{ menuActive('admin.providentfund.profit') }}">
                    <a href="{{ route('admin.providentfund.profit') }}"><i class="bi bi-percent"></i>@lang('Credit Profit')</a>
                </li>
                <li class="{{ menuActive('admin.providentfund.setting') }}">
                    <a href="{{ route('admin.providentfund.setting') }}"><i class="bi bi-sliders"></i>@lang('Fund Rules')</a>
                </li>
            </ul>
        </li>
        <li class="sidebar--menu sidebar--dropdown {{ menuActive('admin.festivalbonus*') }}">
            <a class="has-arrow" href="javascript:;">
                <div class="parent-icon"><i class="bi bi-gift"></i></div>
                <div class="menu-title">@lang('Festival Bonus')</div>
            </a>
            <ul>
                <li class="{{ menuActive('admin.festivalbonus.index') }}">
                    <a href="{{ route('admin.festivalbonus.index') }}"><i class="bi bi-calendar-event"></i>@lang('Occasions')</a>
                </li>
                <li class="{{ menuActive('admin.festivalbonusdetail.index') }}">
                    <a href="{{ route('admin.festivalbonusdetail.index') }}"><i class="bi bi-list-check"></i>@lang('Bonus Sheet')</a>
                </li>
                <li class="{{ menuActive('admin.festivalbonuspayment.index') }}">
                    <a href="{{ route('admin.festivalbonuspayment.index') }}"><i class="bi bi-cash-coin"></i>@lang('Bonus Payments')</a>
                </li>
            </ul>
        </li>
        @include('admin.partials.sidenav_crud', ['only' => ['HR & Admin', 'Admin & Assets']])
        <li class="sidebar--menu {{ menuActive('admin.asset*') }}">
            <a href="{{ route('admin.asset.index') }}">
                <div class="parent-icon"><i class="bi bi-hdd-stack"></i></div>
                <div class="menu-title">@lang('Assets')</div>
            </a>
        </li>

        <li class="menu-label">@lang('Reports')</li>

        @include('admin.partials.sidenav_crud', ['only' => ['Dashboard & Reports']])
        @include('admin.partials.reports_sidenav')

        <li class="menu-label">@lang('Setup')</li>

        @include('admin.partials.sidenav_crud', ['setup' => true])

        <li class="menu-label">@lang('Administration')</li>

        {{-- Every item under this one is super-admin-only (App\Lib\PermissionPolicy),
             so for anybody else the dropdown would open onto nothing. --}}
        @if (adminCan('admin.staff.index', 'admin.roles.index', 'admin.permissions.index'))
        <li class="sidebar--menu sidebar--dropdown {{ menuActive(['admin.staff*', 'admin.roles*', 'admin.permissions*']) }}">
            <a class="has-arrow" href="javascript:;">
                <div class="parent-icon"><i class="bi bi-shield-lock"></i></div>
                <div class="menu-title">@lang('Users & Access')</div>
            </a>
            <ul>
                @if (adminCan('admin.staff.index'))
                <li class="{{ menuActive('admin.staff.index') }}">
                    <a href="{{ route('admin.staff.index') }}"><i class="bi bi-person-gear"></i>@lang('All Staff')</a>
                </li>
                @endif
                @if (adminCan('admin.roles.index'))
                <li class="{{ menuActive('admin.roles.index') }}">
                    <a href="{{ route('admin.roles.index') }}"><i class="bi bi-diagram-2"></i>@lang('Roles')</a>
                </li>
                @endif
                @if (adminCan('admin.permissions.index'))
                <li class="{{ menuActive('admin.permissions.index') }}">
                    <a href="{{ route('admin.permissions.index') }}"><i class="bi bi-key"></i>@lang('Permissions')</a>
                </li>
                @endif
            </ul>
        </li>
        @endif
        @if (adminCan('admin.auditlog.index'))
        <li class="sidebar--menu {{ menuActive('admin.auditlog*') }}">
            <a href="{{ route('admin.auditlog.index') }}">
                <div class="parent-icon"><i class="bi bi-clock-history"></i></div>
                <div class="menu-title">@lang('Audit Log')</div>
            </a>
        </li>
        @endif
        @if (adminCan('admin.systemhealth.index'))
        <li class="sidebar--menu {{ menuActive('admin.systemhealth*') }}">
            <a href="{{ route('admin.systemhealth.index') }}">
                <div class="parent-icon"><i class="bi bi-heart-pulse"></i></div>
                <div class="menu-title">@lang('System Health')</div>
            </a>
        </li>
        @endif
        @include('admin.partials.sidenav_crud', ['only' => ['Security & System']])
        <li class="sidebar--menu sidebar--dropdown {{ menuActive(['admin.setting.index', 'admin.documentterm*', 'admin.setting.system*', 'admin.setting.cookie', 'admin.setting.logo.icon', 'admin.setting.custom*', 'admin.country*', 'admin.extensions*', 'admin.language*', 'admin.seo', 'admin.maintenance.mode']) }}">
            <a href="javascript:;" class="has-arrow">
                <div class="parent-icon"><i class="bi bi-sliders"></i></div>
                <div class="menu-title">@lang('System Settings')</div>
            </a>
            <ul>
                @if (adminCan('admin.setting.index'))
                <li class="{{ menuActive('admin.setting.index') }}">
                    <a href="{{ route('admin.setting.index') }}"><i class="bi bi-gear"></i>@lang('General Setting')</a>
                </li>
                @endif
                <li class="{{ menuActive('admin.documentterm.index') }}">
                    <a href="{{ route('admin.documentterm.index') }}"><i class="bi bi-card-checklist"></i>@lang('Terms & Conditions')</a>
                </li>
                @if (adminCan('admin.setting.system.configuration'))
                <li class="{{ menuActive('admin.setting.system.configuration') }}">
                    <a href="{{ route('admin.setting.system.configuration') }}"><i class="bi bi-toggles"></i>@lang('System Configuration')</a>
                </li>
                @endif
                @if (adminCan('admin.setting.logo.icon'))
                <li class="{{ menuActive('admin.setting.logo.icon') }}">
                    <a href="{{ route('admin.setting.logo.icon') }}"><i class="bi bi-image"></i>@lang('Logo & Favicon')</a>
                </li>
                @endif
                <li class="{{ menuActive('admin.country.index') }}">
                    <a href="{{ route('admin.country.index') }}"><i class="bi bi-globe2"></i>@lang('Country')</a>
                </li>
                @if (adminCan('admin.extensions.index'))
                <li class="{{ menuActive('admin.extensions.index') }}">
                    <a href="{{ route('admin.extensions.index') }}"><i class="bi bi-puzzle"></i>@lang('Extensions')</a>
                </li>
                @endif
                @if (adminCan('admin.language.manage'))
                <li class="{{ menuActive('admin.language.manage') }}">
                    <a href="{{ route('admin.language.manage') }}"><i class="bi bi-translate"></i>@lang('Language')</a>
                </li>
                @endif
                @if (adminCan('admin.maintenance.mode'))
                <li class="{{ menuActive('admin.maintenance.mode') }}">
                    <a href="{{ route('admin.maintenance.mode') }}"><i class="bi bi-cone-striped"></i>@lang('Maintenance Mode')</a>
                </li>
                @endif
                @if (adminCan('admin.setting.cookie'))
                <li class="{{ menuActive('admin.setting.cookie') }}">
                    <a href="{{ route('admin.setting.cookie') }}"><i class="bi bi-shield-check"></i>@lang('GDPR Cookie')</a>
                </li>
                @endif
                @if (adminCan('admin.setting.custom.css'))
                <li class="{{ menuActive('admin.setting.custom.css') }}">
                    <a href="{{ route('admin.setting.custom.css') }}"><i class="bi bi-code-slash"></i>@lang('Custom CSS')</a>
                </li>
                @endif
            </ul>
        </li>
        <li class="sidebar--menu sidebar--dropdown {{ menuActive(['admin.setting.notification*', 'admin.subscriber*', 'admin.domainconfig*', 'admin.setting.sms', 'admin.sms*']) }}">
            <a class="has-arrow" href="javascript:;">
                <div class="parent-icon"><i class="bi bi-bell"></i></div>
                <div class="menu-title">@lang('Notifications')</div>
            </a>
            <ul>
                @if (adminCan('admin.setting.notification.global'))
                <li class="{{ menuActive('admin.setting.notification.global') }}">
                    <a href="{{ route('admin.setting.notification.global') }}"><i class="bi bi-globe"></i>@lang('Global Template')</a>
                </li>
                @endif
                @if (adminCan('admin.setting.notification.email'))
                <li class="{{ menuActive('admin.setting.notification.email') }}">
                    <a href="{{ route('admin.setting.notification.email') }}"><i class="bi bi-envelope"></i>@lang('Email Setting')</a>
                </li>
                @endif
                @if (adminCan('admin.setting.notification.sms'))
                <li class="{{ menuActive('admin.setting.notification.sms') }}">
                    <a href="{{ route('admin.setting.notification.sms') }}"><i class="bi bi-chat-dots"></i>@lang('SMS Setting')</a>
                </li>
                @endif
                @if (adminCan('admin.setting.notification.templates'))
                <li class="{{ menuActive('admin.setting.notification.templates') }}">
                    <a href="{{ route('admin.setting.notification.templates') }}"><i class="bi bi-files"></i>@lang('Notification Templates')</a>
                </li>
                @endif
                {{-- These three existed but nothing linked them --}}
                <li class="{{ menuActive('admin.domainconfig.index') }}">
                    <a href="{{ route('admin.domainconfig.index') }}"><i class="bi bi-hdd-network"></i>@lang('Mail Domain Config')</a>
                </li>
                @if (adminCan('admin.setting.sms'))
                <li class="{{ menuActive('admin.setting.sms') }}">
                    <a href="{{ route('admin.setting.sms') }}"><i class="bi bi-phone"></i>@lang('SMS Gateway')</a>
                </li>
                @endif
                <li class="{{ menuActive('admin.sms.history') }}">
                    <a href="{{ route('admin.sms.history') }}"><i class="bi bi-clock-history"></i>@lang('SMS History')</a>
                </li>
                <li class="{{ menuActive('admin.subscriber.index') }}">
                    <a href="{{ route('admin.subscriber.index') }}"><i class="bi bi-envelope-heart"></i>@lang('Subscribers')</a>
                </li>
            </ul>
        </li>
        <li class="sidebar--menu sidebar--dropdown {{ menuActive('admin.support*') }}">
            <a class="has-arrow" href="javascript:;">
                <div class="parent-icon"><i class="bi bi-chat-right-dots"></i></div>
                <div class="menu-title">@lang('Customer Support')</div>
            </a>
            <ul>
                <li class="{{ menuActive('admin.support.pending') }}">
                    <a href="{{ route('admin.support.pending') }}">
                        <i class="bi bi-hourglass-split"></i>@lang('Pending')
                        @if ($pendingSupportCount ?? 0)
                            <span class="badge bg-danger ms-auto">{{ $pendingSupportCount }}</span>
                        @endif
                    </a>
                </li>
                <li class="{{ menuActive('admin.support.answered') }}">
                    <a href="{{ route('admin.support.answered') }}"><i class="bi bi-reply"></i>@lang('Answered')</a>
                </li>
                <li class="{{ menuActive('admin.support.closed') }}">
                    <a href="{{ route('admin.support.closed') }}"><i class="bi bi-check2-circle"></i>@lang('Closed')</a>
                </li>
                <li class="{{ menuActive('admin.support.index') }}">
                    <a href="{{ route('admin.support.index') }}"><i class="bi bi-list-ul"></i>@lang('All Support')</a>
                </li>
            </ul>
        </li>

        <li class="menu-label">@lang('Website')</li>


        @if (adminCan('admin.websiteanalytics.index'))
        <li class="sidebar--menu {{ menuActive('admin.websiteanalytics*') }}">
            <a href="{{ route('admin.websiteanalytics.index') }}">
                <div class="parent-icon"><i class="bi bi-graph-up"></i></div>
                <div class="menu-title">@lang('Visitor Analytics')</div>
            </a>
        </li>
        @endif

        @if (adminCan('admin.websiteseo.index'))
        <li class="sidebar--menu {{ menuActive('admin.websiteseo*') }}">
            <a href="{{ route('admin.websiteseo.index') }}">
                <div class="parent-icon"><i class="bi bi-search"></i></div>
                <div class="menu-title">@lang('SEO & Tracking')</div>
            </a>
        </li>
        @endif

        @if (adminCan('admin.websitelead.index'))
        <li class="sidebar--menu {{ menuActive('admin.websitelead*') }}">
            <a href="{{ route('admin.websitelead.index') }}">
                <div class="parent-icon"><i class="bi bi-person-lines-fill"></i></div>
                <div class="menu-title">@lang('Website Leads')</div>
                @if ($newLeadCount ?? 0)
                    <span class="badge bg-danger ms-auto">{{ $newLeadCount }}</span>
                @endif
            </a>
        </li>
        @endif

        <li class="sidebar--menu {{ menuActive('admin.frontend.manage.pages') }}">
            <a href="{{ route('admin.frontend.manage.pages') }}">
                <div class="parent-icon"><i class="bi bi-file-earmark-richtext"></i></div>
                <div class="menu-title">@lang('Manage Website Pages')</div>
            </a>
        </li>

        <li class="sidebar--menu sidebar--dropdown {{ menuActive('admin.frontend.sections*') }}">
            <a href="javascript:;" class="has-arrow">
                <div class="parent-icon"><i class="bi bi-bookshelf"></i></div>
                <div class="menu-title">@lang('Edit Website Content')</div>
            </a>
            <ul>
                @php
                    $lastSegment = collect(request()->segments())->last();
                @endphp
                @foreach (getPageSections(true) as $k => $secs)
                    @if ($secs['builder'])
                        <li class="{{ $lastSegment == $k ? 'mm-active' : '' }}">
                            <a href="{{ route('admin.frontend.sections', $k) }}">
                                <i class="bi bi-chevron-right"></i>{{ __($secs['name']) }}
                            </a>
                        </li>
                    @endif
                @endforeach
            </ul>
        </li>
    </ul>
</aside>

@push('style')
<style>
    .sidebar-wrapper .erp-menu-search { margin-top: 60px; }
    .sidebar-wrapper .erp-menu-search + .metismenu { margin-top: 0; }
    .erp-menu-search .form-control, .erp-menu-search .input-group-text { font-size: .85rem; }
    .wrapper.toggled:not(.sidebar-hovered) .sidebar-wrapper .erp-menu-search { display: none; }
    .wrapper.toggled:not(.sidebar-hovered) .sidebar-wrapper .erp-menu-search + .metismenu { margin-top: 60px; }
    #menu.menu-filtering ul.mm-collapse, #menu.menu-filtering ul { display: block !important; height: auto !important; }
    #menu.menu-filtering .has-arrow::after { display: none; }
</style>
@endpush

@push('script')
<script>
    (function () {
        var box = document.getElementById('erpMenuSearch');
        var menu = document.getElementById('menu');
        var none = document.getElementById('erpMenuNoMatch');
        if (!box || !menu) return;
        var norm = function (t) { return (t || '').toLowerCase().replace(/\s+/g, ' ').trim(); };
        box.addEventListener('input', function () {
            var q = norm(box.value);
            var items = menu.querySelectorAll('li');
            if (!q) {
                menu.classList.remove('menu-filtering');
                items.forEach(function (li) { li.style.display = ''; });
                none.classList.add('d-none');
                return;
            }
            menu.classList.add('menu-filtering');
            items.forEach(function (li) { li.style.display = 'none'; });
            var hits = 0;
            menu.querySelectorAll('li').forEach(function (li) {
                if (li.classList.contains('menu-label')) return;
                if (li.querySelector('ul')) return; /* parents show only through a matching child */
                var a = li.querySelector('a');
                if (!a) return;
                var parent = li.parentElement.closest('li.sidebar--dropdown');
                var text = norm(a.textContent + ' ' + (parent ? parent.querySelector('.menu-title').textContent : ''));
                if (q.split(' ').every(function (w) { return text.indexOf(w) !== -1; })) {
                    hits++;
                    li.style.display = '';
                    for (var p = li.parentElement.closest('li'); p; p = p.parentElement.closest('li')) p.style.display = '';
                }
            });
            none.classList.toggle('d-none', hits > 0);
        });
        box.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') { box.value = ''; box.dispatchEvent(new Event('input')); }
            if (e.key === 'Enter') {
                var first = Array.prototype.find.call(menu.querySelectorAll('li:not(.sidebar--dropdown) > a'),
                    function (a) { return a.offsetParent !== null; });
                if (first) { e.preventDefault(); window.location = first.href; }
            }
        });
    })();
</script>
@endpush
