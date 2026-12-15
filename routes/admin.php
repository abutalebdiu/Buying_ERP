<?php

use Illuminate\Support\Facades\Route;


use App\Http\Controllers\Admin\HR\LoanController;
use App\Http\Controllers\Admin\HR\EmployeeController;

use App\Http\Controllers\Admin\Order\OrderController;

use App\Http\Controllers\Admin\Report\AssetController;

use App\Http\Controllers\Admin\HR\AttendanceController;
use App\Http\Controllers\Admin\HR\SalaryTypeController;
use App\Http\Controllers\Admin\Product\StockController;
use App\Http\Controllers\Admin\HR\SalarySetupController;
use App\Http\Controllers\Admin\Order\PerchaseController;

use App\Http\Controllers\Admin\Account\AccountController;
use App\Http\Controllers\Admin\Account\DepositController;

use App\Http\Controllers\Admin\Expense\ExpenseController;

use App\Http\Controllers\Admin\Product\ProductController;
use App\Http\Controllers\Admin\Setting\CountryController;

use App\Http\Controllers\Admin\HR\SalaryAdvanceController;
use App\Http\Controllers\Admin\HR\SalaryGenerateController;

use App\Http\Controllers\Admin\Order\OrderDetailController;
use App\Http\Controllers\Admin\Order\OrderReturnController;
use App\Http\Controllers\Admin\Account\ModuleTypeController;

use App\Http\Controllers\Admin\Account\WithdrawalController;
use App\Http\Controllers\Admin\HR\SalaryDeductionController;
use App\Http\Controllers\Admin\Account\CashAdvanceController;
use App\Http\Controllers\Admin\HR\SalaryBonusSetupController;

use App\Http\Controllers\Admin\Warehouse\WarehouseController;
use App\Http\Controllers\Admin\Account\OrderPaymentController;
use App\Http\Controllers\Admin\Order\PurchaseReturnController;


use App\Http\Controllers\Admin\Account\OfficialLoanController;
use App\Http\Controllers\Admin\Account\OfficialLoanPaymentController;

use App\Http\Controllers\Admin\Account\CustomerLoanController;
use App\Http\Controllers\Admin\Account\CustomerLoanPaymentController;

use App\Http\Controllers\Admin\Product\ProductBrandController;
use App\Http\Controllers\Admin\Product\ProductStockController;
use App\Http\Controllers\Admin\Account\PaymentMethodController;
use App\Http\Controllers\Admin\Product\ProductDamageController;
use App\Http\Controllers\Admin\HR\ConveyanceAllowanceController;
use App\Http\Controllers\Admin\Service\ServiceInvoiceController;
use App\Http\Controllers\Admin\Account\AccountTransferController;
use App\Http\Controllers\Admin\Account\CustomerAdvanceController;
use App\Http\Controllers\Admin\Account\SupplierAdvanceController;
use App\Http\Controllers\Admin\Expense\ExpenseCategoryController;
use App\Http\Controllers\Admin\HR\SalaryPaymentHistoryController;
use App\Http\Controllers\Admin\Product\ProductCategoryController;
use App\Http\Controllers\Admin\Account\ReturnCashAdvanceController;
use App\Http\Controllers\Admin\Order\Quotation\QuotationController;
use App\Http\Controllers\Admin\Account\CustomerDuePaymentController;
use App\Http\Controllers\Admin\Account\DepositCashAdvanceController;
use App\Http\Controllers\Admin\Account\OrderReturnPaymentController;
use App\Http\Controllers\Admin\Account\SupplierDuePaymentController;
use App\Http\Controllers\Admin\Account\TransactionHistoryController;
use App\Http\Controllers\Admin\Account\OrderSupplierPaymentController;
use App\Http\Controllers\Admin\Account\PurchaseReturnPaymentController;
use App\Http\Controllers\Admin\Expense\ExpensePaymentHistoryController;
use App\Http\Controllers\Admin\HR\ConveyanceAllowancePaymentController;
use App\Http\Controllers\Admin\Service\ServiceInvoicePaymentController;
use App\Http\Controllers\Admin\Order\Quotation\QuotationDetailController;
use App\Http\Controllers\Admin\Order\Requisition\RequisitionController;
use App\Http\Controllers\Admin\Order\Requisition\RequisitionDetailController;
use App\Http\Controllers\Admin\Account\CustomerSettlementController;
use App\Http\Controllers\Admin\Account\SupplierSettlementController;

Route::middleware('admin', 'adminPermission')->group(function () {

    Route::controller(\App\Http\Controllers\Admin\Setting\AuditLogController::class)->prefix('audit-log')->name('auditlog.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('logins', 'logins')->name('logins');
    });

    // Terms & conditions library offered on quotations, invoices, challans and requisitions
    Route::resource('documentterm', \App\Http\Controllers\Admin\Setting\DocumentTermController::class)
        ->only(['index', 'store', 'update', 'destroy']);

    // Buyer price offers (the quotations table): made from an inquiry or a cost sheet, approved, then made into a
    // Draft order on the Order Board. Route names stay admin.quotation.* so the granted permissions carry on.
    Route::resource('quotation', \App\Http\Controllers\Admin\Costing\PriceOfferController::class);
    Route::post('quotation/{quotation}/revise', [\App\Http\Controllers\Admin\Costing\PriceOfferController::class, 'revise'])->name('quotation.revise');
    Route::post('quotation/{quotation}/outcome', [\App\Http\Controllers\Admin\Costing\PriceOfferController::class, 'outcome'])->name('quotation.outcome');

    Route::group(['prefix' => 'quotations', 'as' => 'quotations.'], function () {
        Route::get('/search-product', [QuotationController::class, 'searchProduct'])->name('searchProduct');
        Route::get('/search-customers', [QuotationController::class, 'searchCustomer'])->name('searchCustomer');
    });
    // Employee-submitted quotations wait in ?approval_status=Pending until one of these runs.
    Route::post('quotation/approve/{quotation}', [\App\Http\Controllers\Admin\Costing\PriceOfferController::class, 'approve'])->name('quotation.approve');
    Route::post('quotation/reject/{quotation}', [\App\Http\Controllers\Admin\Costing\PriceOfferController::class, 'reject'])->name('quotation.reject');

    Route::get('quotation/invoice/print/{id}', [\App\Http\Controllers\Admin\Costing\PriceOfferController::class, 'printinvoice'])->name('quotation.invoice.print');
    // Line items have no screens of their own — only the delete button on the
    // parent document's show page. Phase 0 dropped the rest of the resource:
    // those views never existed and every one of them returned 500.
    Route::resource('quotationdetail', QuotationDetailController::class)->only(['destroy'])->middleware('oldsales:admin.quotation.index');



    // Requisition Order
    // Old local-sale screens (App\Support\OldSales): open for new entries only under the old finance setting.
    Route::resource('requisition', RequisitionController::class)->middleware('oldsales:admin.requisition.index');

    // Goods taken out in the morning and brought back in the evening
    Route::get('requisitions/pending-return', [RequisitionController::class, 'pendingReturn'])->name('requisition.pending');
    Route::get('requisitions/sale-report', [RequisitionController::class, 'salesReport'])->name('requisition.report');
    Route::get('requisitions/return/{requisition}', [RequisitionController::class, 'returnForm'])->name('requisition.return')->middleware('oldsales:admin.requisition.index');
    Route::post('requisitions/return/{requisition}', [RequisitionController::class, 'saveReturn'])->name('requisition.return.save')->middleware('oldsales:admin.requisition.index');
    Route::post('requisitions/reopen/{requisition}', [RequisitionController::class, 'reopen'])->name('requisition.reopen')->middleware('oldsales:admin.requisition.index');

    Route::group(['prefix' => 'requisitions', 'as' => 'requisitions.'], function () {
        Route::get('/search-product', [RequisitionController::class, 'searchProduct'])->name('searchProduct');
        Route::get('/searchemployees', [RequisitionController::class, 'searchEmployee'])->name('searchEmployee');
    });

    // Employee submission review queues (?approval_status=Pending on each list)
    Route::post('requisition/approve/{requisition}', [RequisitionController::class, 'approve'])->name('requisition.approve')->middleware('oldsales:admin.requisition.index');
    Route::post('requisition/reject/{requisition}', [RequisitionController::class, 'reject'])->name('requisition.reject')->middleware('oldsales:admin.requisition.index');
    Route::post('expense/approve/{expense}', [ExpenseController::class, 'approve'])->name('expense.approve');
    Route::post('expense/reject/{expense}', [ExpenseController::class, 'reject'])->name('expense.reject');
    // Look at an employee's bill, and correct the tax, before approving it
    // — docs/service-and-banking-plan.md step 3.
    Route::get('serviceinvoice/review/{serviceinvoice}', [ServiceInvoiceController::class, 'review'])->name('serviceinvoice.review');
    Route::post('serviceinvoice/approve/{serviceinvoice}', [ServiceInvoiceController::class, 'approve'])->name('serviceinvoice.approve');
    Route::post('serviceinvoice/reject/{serviceinvoice}', [ServiceInvoiceController::class, 'reject'])->name('serviceinvoice.reject');

    Route::get('requisition/invoice/print/{id}', [RequisitionController::class, 'printinvoice'])->name('requisition.invoice.print');
    Route::resource('requisitiondetail', RequisitionDetailController::class)->only(['destroy'])->middleware('oldsales:admin.requisition.index');

    // Sales Order
    // The old BDT order form: under the export flow its create and edit open the Order Board's own form.
    Route::resource('order', OrderController::class)->middleware('oldsales:order');

    Route::get('sale/order/search-product', [OrderController::class, 'searchProduct'])->name('order.searchProduct');
    Route::get('sale/order/search-customer', [OrderController::class, 'searchCustomer'])->name('order.searchCustomer');
    Route::get('sale/order/search-reference', [OrderController::class, 'searchReferance'])->name('order.searchReferance');

    Route::get('order/invoice/print/{id}', [OrderController::class, 'printinvoice'])->name('order.invoice.print');
    Route::get('order/challan/print/{id}', [OrderController::class, 'printchallan'])->name('order.challan.print');
    Route::resource('orderdetail', OrderDetailController::class)->only(['destroy'])->middleware('oldsales:admin.ordermerch.index');
    Route::resource('orderpayment', OrderPaymentController::class)->except(['show'])->middleware('oldsales:admin.orderpayment.index');

    // The customer statement that is sent out: ledger on screen, PDF and Excel
    Route::get('customer/ledger/{id}', [\App\Http\Controllers\Admin\Order\CustomerLedgerController::class, 'show'])->name('customers.ledger');

    Route::resource('orderreturn',OrderReturnController::class)->middleware('oldsales:admin.orderreturn.index');
    Route::resource('orderreturnpayment',OrderReturnPaymentController::class)->except(['show'])->middleware('oldsales:admin.orderreturnpayment.index');

    // purchase route
    Route::group(['prefix' => 'purchase', 'as' => 'purchase.'], function () {
        Route::get('index', [PerchaseController::class, 'index'])->name('index');
        Route::get('create', [PerchaseController::class, 'create'])->name('create');
        Route::post('store', [PerchaseController::class, 'store'])->name('store');
        Route::get('show/{id}', [PerchaseController::class, 'show'])->name('show');
        Route::get('edit/{id}', [PerchaseController::class, 'edit'])->name('edit');
        Route::post('update/{id}', [PerchaseController::class, 'update'])->name('update');
        Route::delete('destroy/{id}', [PerchaseController::class, 'destroy'])->name('destroy');

        Route::get('invoice/print/{id}', [PerchaseController::class, 'printinvoice'])->name('invoice.print');
    });

    Route::get('purchase/search-product', [PerchaseController::class, 'searchProduct'])->name('purchase.searchProduct');
    Route::get('purchase/search-supplier', [PerchaseController::class, 'searchSupplier'])->name('purchase.searchSupplier');

    Route::resource('ordersupplierpayment', OrderSupplierPaymentController::class)->except(['show']);
    Route::resource('purchasereturn', PurchaseReturnController::class);
    Route::resource('purchasereturnpayment', PurchaseReturnPaymentController::class)->except(['show']);




    // HR

   // Payroll
    Route::resource('employee',App\Http\Controllers\Admin\HR\EmployeeController::class);
    // Opens the employee's own portal, with a way back
    // SEC-11: the CV is not in public/; this is the only way to it.
    Route::get('employee/{employee}/attachment', [App\Http\Controllers\Admin\HR\EmployeeController::class, 'attachment'])->name('employee.attachment');
    Route::post('employee/{employee}/portal', [App\Http\Controllers\Admin\HR\EmployeeController::class, 'portal'])->name('employee.portal');
    Route::resource('department', App\Http\Controllers\Admin\HR\DepartmentController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('salarytype',App\Http\Controllers\Admin\HR\SalaryTypeController::class)->except(['show']);
    Route::resource('salaryadvance',App\Http\Controllers\Admin\HR\SalaryAdvanceController::class)->except(['show']);
    Route::resource('salarybonussetup',App\Http\Controllers\Admin\HR\SalaryBonusSetupController::class)->except(['show']);

    // ---- Festival bonus ------------------------------------------------
    // An occasion (name, date, rate), the sheet it generates, and the payments.
    // ->parameters() is not cosmetic: Laravel singularises "festivalbonus" to
    // "festivalbonu", and implicit route-model binding matches on the parameter
    // NAME. The controller's $festivalbonus therefore never bound, so edit and
    // delete silently did nothing while still reporting success.
    Route::resource('festivalbonus', App\Http\Controllers\Admin\HR\FestivalBonusController::class)
        ->parameters(['festivalbonus' => 'festivalbonus']);
    Route::post('festivalbonus/{festivalbonus}/generate',
        [App\Http\Controllers\Admin\HR\FestivalBonusController::class, 'generate'])
        ->name('festivalbonus.generate');

    Route::resource('festivalbonusdetail', App\Http\Controllers\Admin\HR\FestivalBonusDetailController::class)
        ->only(['index', 'edit', 'update', 'destroy']);

    Route::resource('festivalbonuspayment', App\Http\Controllers\Admin\HR\FestivalBonusPaymentController::class)
        ->except(['show']);
    Route::post('festivalbonuspayment/multiple',
        [App\Http\Controllers\Admin\HR\FestivalBonusPaymentController::class, 'multiplepayment'])
        ->name('festivalbonuspayment.multiple');
    Route::resource('loan',App\Http\Controllers\Admin\HR\LoanController::class)->except(['show']);

    // Loan repaid in cash, outside the monthly salary deduction. `create` is
    // reached from a loan row, so it takes ?loan_id= rather than listing loans.
    Route::resource('loanreturn', App\Http\Controllers\Admin\HR\LoanReturnController::class);

    // Salary owed for an earlier month; paid through a later payroll run.
    Route::resource('arrearsalary', App\Http\Controllers\Admin\HR\ArrearSalaryController::class);

    // Overtime, entered a department at a time.
    Route::resource('overtimeallowance', App\Http\Controllers\Admin\HR\OverTimeAllowanceController::class);

    // Salary review. `index` is the history; `create`/`store` is the sheet.
    Route::resource('salaryincrement', App\Http\Controllers\Admin\HR\SalaryIncrementController::class)
        ->except(['edit', 'update']);

    // Payslips. Printing only reads, so it is a GET — which also keeps the CSRF
    // token out of the filter form's query string. `print` is declared before
    // the wildcard so it is not swallowed by it.
    Route::get('payslip', [App\Http\Controllers\Admin\HR\PayslipController::class, 'index'])->name('payslip.index');
    Route::get('payslip/print', [App\Http\Controllers\Admin\HR\PayslipController::class, 'print'])->name('payslip.print');
    Route::get('payslip/{salarygenerate}', [App\Http\Controllers\Admin\HR\PayslipController::class, 'single'])
        ->name('payslip.single');

    // Provident fund. Monthly contributions are written by the salary run, so
    // there is no "add a contribution" screen — only the entries a human makes:
    // an opening balance, the year's profit, and a withdrawal.
    Route::controller(App\Http\Controllers\Admin\HR\ProvidentFundController::class)->group(function () {
        Route::get('providentfund', 'index')->name('providentfund.index');
        Route::get('providentfund/members', 'members')->name('providentfund.members');
        Route::get('providentfund/setting', 'settings')->name('providentfund.setting');
        Route::post('providentfund/setting', 'settingsUpdate')->name('providentfund.setting.update');
        Route::get('providentfund/opening', 'openingForm')->name('providentfund.opening');
        Route::post('providentfund/opening', 'openingStore')->name('providentfund.opening.store');
        Route::get('providentfund/profit', 'profitForm')->name('providentfund.profit');
        Route::post('providentfund/profit', 'profitStore')->name('providentfund.profit.store');
        Route::get('providentfund/withdrawal', 'withdrawalForm')->name('providentfund.withdrawal');
        Route::post('providentfund/withdrawal', 'withdrawalStore')->name('providentfund.withdrawal.store');
        // Declared last so the fixed paths above are not swallowed by it.
        // Both sides of the fund — docs/accounting-plan.md step 9
        Route::get('providentfund/fund-statement', 'fundStatement')->name('providentfund.fundstatement');
        Route::get('providentfund/register', 'register')->name('providentfund.register');
        Route::get('providentfund/reconciliation', 'reconciliation')->name('providentfund.reconciliation');
        Route::get('providentfund/forfeit', 'forfeitForm')->name('providentfund.forfeitForm');
        Route::post('providentfund/forfeit', 'forfeit')->name('providentfund.forfeit');
        Route::get('providentfund/statement/{employee}', 'statement')->name('providentfund.statement');
        Route::delete('providentfund/{providentfund}', 'destroy')->name('providentfund.destroy');
    });

    // ->except(['show']): SalaryDeductionController@show is an empty stub and
    // admin.hr.salarydeductions.show was never written, so the route only ever
    // returned a blank page. A deduction is a handful of fields the edit screen
    // already shows.
    Route::resource('salarydeduction',App\Http\Controllers\Admin\HR\SalaryDeductionController::class)->except(['show']);
    // Edited from the employee's salary-generate screen; no list screen exists.
    Route::resource('salarysetup', SalarySetupController::class)->only(['store']);
    Route::resource('salarygenerate',App\Http\Controllers\Admin\HR\SalaryGenerateController::class);
    Route::resource('salarypaymenthistory',App\Http\Controllers\Admin\HR\SalaryPaymentHistoryController::class)->except(['show']);
    Route::resource('conveyanceallowance',App\Http\Controllers\Admin\HR\ConveyanceAllowanceController::class);
    Route::resource('conveyanceallowancepayment',App\Http\Controllers\Admin\HR\ConveyanceAllowancePaymentController::class)->except(['show']);

    // Expense
    Route::resource('expensecategory', ExpenseCategoryController::class)->except(['show']);
    Route::resource('expense', ExpenseController::class);

    // Paying an approved employee claim
    Route::get('expense/{expense}/pay', [ExpenseController::class, 'payForm'])->name('expense.pay');
    Route::post('expense/{expense}/pay', [ExpenseController::class, 'pay'])->name('expense.pay.store');
    // Expense payment history is a DERIVED ledger: rows are written by
    // ExpenseController::store(). Account::balance() sums this table, so a
    // hand-typed row or amount silently moves a real account balance. Its
    // create/edit blades were Hotel forms and its store() validated a `name`
    // column the table does not have — index-only, like transactionhistory.
    Route::resource('expensepaymenthistory', ExpensePaymentHistoryController::class)->only(['index']);

    // Salary Management
    Route::resource('attendance', AttendanceController::class)->except(['show']);

    // What employees send from their portal, waiting for a decision
    Route::controller(\App\Http\Controllers\Admin\HR\EmployeeRequestController::class)->group(function () {
        Route::get('employee-requests', 'index')->name('employeerequest.index');
        Route::get('employee-requests/{type}/{id}', 'show')->name('employeerequest.show');
        Route::post('employee-requests/{type}/{id}/approve', 'approve')->name('employeerequest.approve');
        Route::post('employee-requests/{type}/{id}/reject', 'reject')->name('employeerequest.reject');
    });


    // Account
    Route::resource('paymentmethod', PaymentMethodController::class)->except(['show']);
    Route::resource('account', AccountController::class);

    // Chart of accounts — docs/accounting-plan.md step 1
    Route::controller(\App\Http\Controllers\Admin\Account\LedgerAccountController::class)->group(function () {
        Route::get('chart-of-accounts', 'index')->name('ledger.index');
        Route::post('chart-of-accounts', 'store')->name('ledger.store');
        Route::put('chart-of-accounts/{ledger}', 'update')->name('ledger.update');
        Route::delete('chart-of-accounts/{ledger}', 'destroy')->name('ledger.destroy');
    });

    // Financial years — docs/accounting-plan.md step 2
    Route::controller(\App\Http\Controllers\Admin\Account\FinancialYearController::class)->group(function () {
        Route::get('financial-years', 'index')->name('financialyear.index');
        Route::post('financial-years', 'store')->name('financialyear.store');
        Route::put('financial-years/{financialyear}', 'update')->name('financialyear.update');
        Route::delete('financial-years/{financialyear}', 'destroy')->name('financialyear.destroy');
        Route::post('financial-years/{financialyear}/close', 'close')->name('financialyear.close');
        Route::post('financial-years/{financialyear}/reopen', 'reopen')->name('financialyear.reopen');
    });

    // Closing a financial year — docs/accounting-plan.md step 11
    Route::controller(\App\Http\Controllers\Admin\Account\YearEndController::class)->group(function () {
        Route::get('year-end', 'index')->name('yearend.index');
        Route::get('year-end/{financialyear}/statement', 'statement')->name('yearend.statement');
        Route::post('year-end/{financialyear}/close', 'close')->name('yearend.close');
        Route::post('year-end/{financialyear}/reopen', 'reopen')->name('yearend.reopen');
    });

    // Fixed assets and depreciation — docs/accounting-plan.md step 7
    Route::controller(\App\Http\Controllers\Admin\Account\DepreciationController::class)->group(function () {
        Route::get('depreciation', 'index')->name('depreciation.index');
        Route::put('depreciation/{asset}', 'update')->name('depreciation.update');
        Route::post('depreciation/run', 'run')->name('depreciation.run');
        Route::post('depreciation/{asset}/dispose', 'dispose')->name('depreciation.dispose');
    });

    // The double-entry journal — docs/accounting-plan.md step 3
    Route::controller(\App\Http\Controllers\Admin\Account\JournalController::class)->group(function () {
        Route::get('journal', 'index')->name('journal.index');
        // Writing the books by hand is granted to the Admin role only.
        Route::get('journal/create', 'create')->name('journal.create');
        Route::post('journal', 'store')->name('journal.store');
        Route::get('journal/{journal}', 'show')->name('journal.show');
        Route::post('journal/{journal}/reverse', 'reverse')->name('journal.reverse');
    });
    // The cheque register — docs/service-and-banking-plan.md step 4.
    // A cheque is never typed in here; it comes into being on the money form
    // that recorded its payment. These routes only move one along.
    Route::controller(\App\Http\Controllers\Admin\Account\ChequeController::class)->group(function () {
        Route::get('cheque', 'index')->name('cheque.index');
        Route::get('cheque/{cheque}', 'show')->name('cheque.show');
        Route::post('cheque/{cheque}/deposit', 'deposit')->name('cheque.deposit');
        Route::post('cheque/{cheque}/clear', 'clear')->name('cheque.clear');
        Route::post('cheque/{cheque}/bounce', 'bounce')->name('cheque.bounce');
        Route::post('cheque/{cheque}/cancel', 'cancel')->name('cheque.cancel');
        Route::post('cheque/{cheque}/reopen', 'reopen')->name('cheque.reopen');
        Route::post('cheque/{cheque}/settled', 'settled')->name('cheque.settled');
    });
    // Bank reconciliation — docs/service-and-banking-plan.md step 5
    Route::controller(\App\Http\Controllers\Admin\Account\ReconciliationController::class)->group(function () {
        Route::get('reconciliation', 'index')->name('reconciliation.index');
        Route::get('reconciliation/create', 'create')->name('reconciliation.create');
        Route::post('reconciliation', 'store')->name('reconciliation.store');
        Route::get('reconciliation/{reconciliation}', 'show')->name('reconciliation.show');
        Route::put('reconciliation/{reconciliation}', 'update')->name('reconciliation.update');
        Route::post('reconciliation/{reconciliation}/close', 'close')->name('reconciliation.close');
        Route::post('reconciliation/{reconciliation}/reopen', 'reopen')->name('reconciliation.reopen');
        Route::delete('reconciliation/{reconciliation}', 'destroy')->name('reconciliation.destroy');
    });
    Route::resource('deposit', DepositController::class)->except(['show']);
    Route::resource('withdrawal', WithdrawalController::class)->except(['show']);
    Route::resource('moduletype', ModuleTypeController::class)->except(['show']);
    // A derived ledger — written by the modules that move money, not by hand.
    Route::resource('transactionhistory', TransactionHistoryController::class)->only(['index']);
    Route::resource('accounttransfer',AccountTransferController::class);
    Route::resource('customeradvance',CustomerAdvanceController::class)->except(['show']);
    Route::resource('supplieradvance',SupplierAdvanceController::class)->except(['show']);
    Route::resource('customerduepayment', CustomerDuePaymentController::class)->except(['show']);
    Route::resource('supplierduepayment', SupplierDuePaymentController::class)->except(['show']);
    Route::resource('cashadvance', CashAdvanceController::class)->except(['show']);
    Route::resource('depositcashadvance', DepositCashAdvanceController::class)->except(['show']);
    Route::resource('returncashadvance', ReturnCashAdvanceController::class)->except(['show']);
    
    Route::resource('officialloan', OfficialLoanController::class);
    Route::resource('officialloanpayment', OfficialLoanPaymentController::class)->except(['show']);
    Route::resource('customerloan', CustomerLoanController::class);
    Route::resource('customerloanpayment', CustomerLoanPaymentController::class)->except(['show']);

    // Service Charge
    Route::resource('serviceinvoice',ServiceInvoiceController::class);
    Route::get('serviceinvoice/print/{id}',[ServiceInvoiceController::class,'printinvoice'])->name('serviceinvoice.print');
    // Receiving one bill, with the four ways a customer can settle it
    // — docs/service-and-banking-plan.md step 2.
    Route::get('serviceinvoicepayment/receive', [\App\Http\Controllers\Admin\Service\ServiceInvoicePaymentController::class, 'receive'])
        ->name('serviceinvoicepayment.receive');
    Route::resource('serviceinvoicepayment',ServiceInvoicePaymentController::class);

    // Warehouse
    Route::resource('productcategory', ProductCategoryController::class)->except(['show']);
    Route::resource('productbrand', ProductBrandController::class)->except(['show']);
    Route::resource('product', ProductController::class);
    Route::post('product/upload', [ProductController::class, 'productupload'])->name('product.upload');
    Route::resource('productstock',ProductStockController::class)->except(['show']);
    Route::resource('productdamage',ProductDamageController::class)->except(['show']);
    Route::resource('stock',StockController::class)->except(['show']);
    Route::resource('warehouse', WarehouseController::class)->except(['show']);
    Route::resource('country',CountryController::class)->except(['show']);
    Route::resource('asset', AssetController::class);

    // customer due payment
    // supplier payment
    // Settlements: a balance cleared without an invoice
    Route::resource('customersettlement', CustomerSettlementController::class)
        ->except(['show'])->parameters(['customersettlement' => 'settlement']);
    Route::resource('suppliersettlement', SupplierSettlementController::class)
        ->except(['show'])->parameters(['suppliersettlement' => 'settlement']);

    // Screens made by `php artisan erp:make-crud` (one line per table).
    require __DIR__ . '/admin_crud.php';
});
