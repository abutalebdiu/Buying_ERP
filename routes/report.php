<?php

use App\Http\Controllers\Admin\Report\CashRegisterController;
use App\Http\Controllers\Admin\Report\CustomerSupplierController;
use App\Http\Controllers\Admin\Report\ExpenseReportController;
use App\Http\Controllers\Admin\Report\FinancialRatioController;
use App\Http\Controllers\Admin\Report\FinancialStatementController;
use App\Http\Controllers\Admin\Report\InventoryValueController;
use App\Http\Controllers\Admin\Report\ProductPurcheseReportControlller;
use App\Http\Controllers\Admin\Report\OperatingCostController;
use App\Http\Controllers\Admin\Report\ProductSellReportController;
use App\Http\Controllers\Admin\Report\ProfitLossController;
use App\Http\Controllers\Admin\Report\PurcheseSaleController;
use App\Http\Controllers\Admin\Report\RegisterReportController;
use App\Http\Controllers\Admin\Report\StockAdjustmentController;
use App\Http\Controllers\Admin\Report\StockReportController;
use App\Http\Controllers\Admin\Report\TaxDeductionReportController;
use App\Http\Controllers\Admin\Report\TrialBalanceController;
use Illuminate\Support\Facades\Route;

// Every route in this file is back office: signed in, and permitted.
// Without this group anyone on the internet could open it.
Route::middleware('admin', 'adminPermission')->group(function () {
    Route::prefix('reports')->name('reports.')->group(function () {
        // The ledger sent to a customer or supplier
        Route::get('/customer-ledger', [\App\Http\Controllers\Admin\Report\PartyLedgerController::class, 'customer'])->name('customerledger');
        Route::get('/supplier-ledger', [\App\Http\Controllers\Admin\Report\PartyLedgerController::class, 'supplier'])->name('supplierledger');
        Route::post('/ledger-email', [\App\Http\Controllers\Admin\Report\PartyLedgerController::class, 'email'])
            ->middleware('throttle:10,1,ledgeremail')->name('ledgeremail');
        // Everyone at once: a list to check first, then one request for each confirmed recipient
        Route::get('/ledger-email-all', [\App\Http\Controllers\Admin\Report\PartyLedgerController::class, 'bulk'])->name('ledgerbulk');
        Route::post('/ledger-email-all', [\App\Http\Controllers\Admin\Report\PartyLedgerController::class, 'bulkSend'])
            ->middleware('throttle:30,1,ledgerbulk')->name('ledgerbulksend');

        // Cash flow, and the ledger every statement drills down to
        Route::get('/cash-flow', [\App\Http\Controllers\Admin\Report\CashFlowController::class, 'cashflow'])->name('cashflow');
        Route::get('/general-ledger', [\App\Http\Controllers\Admin\Report\GeneralLedgerController::class, 'generalledger'])->name('generalledger');
        // How old the money is, both ways
        Route::get('/receivable-ageing', [\App\Http\Controllers\Admin\Report\AgeingReportController::class, 'receivable'])->name('receivableageing');
        Route::get('/payable-ageing', [\App\Http\Controllers\Admin\Report\AgeingReportController::class, 'payable'])->name('payableageing');
        // What it costs to run the business — docs/accounting-plan.md step 10
        Route::get('/operating-cost', [OperatingCostController::class, 'operatingcost'])->name('operatingcost');
        // Return on investment — docs/accounting-plan.md step 8
        Route::get('/financial-ratios', [FinancialRatioController::class, 'ratios'])->name('ratios');
        // Stock at FIFO — docs/accounting-plan.md step 7
        Route::get('/inventory-valuation', [InventoryValueController::class, 'inventoryvalue'])->name('inventoryvalue');
        // The statements — docs/accounting-plan.md step 6
        Route::get('/balance-sheet', [FinancialStatementController::class, 'balancesheet'])->name('balancesheet');
        Route::get('/income-statement', [FinancialStatementController::class, 'incomestatement'])->name('incomestatement');
        // The trial balance — docs/accounting-plan.md step 5
        Route::get('/trial-balance', [TrialBalanceController::class, 'trialbalance'])->name('trialbalance');
        Route::get('/profit-loss', [ProfitLossController::class, 'profitloss'])->name('profitloss');
        Route::get('/purchase-sell', [PurcheseSaleController::class, 'purchasesell'])->name('purchasesell');
        Route::get('/customer-supplier', [CustomerSupplierController::class, 'customersupplier'])->name('customersupplier');
        Route::get('/stock-report', [StockReportController::class, 'stockreport'])->name('stockreport');
        Route::get('/stock-adjustment-report', [StockAdjustmentController::class, 'stockadjustment'])->name('stockadjustment');
        Route::get('/product-purchase-report', [ProductPurcheseReportControlller::class, 'productpurchasereport'])->name('productpurchasereport');
        Route::get('/product-sales-report', [ProductSellReportController::class, 'productsalesreport'])->name('productsalesreport');
        Route::get('/expense-report', [ExpenseReportController::class, 'expensereport'])->name('expensereport');
        Route::get('/register-report', [RegisterReportController::class, 'registerreport'])->name('registerreport');
        Route::get('/cash-register', [CashRegisterController::class, 'cashregister'])->name('cashregister');
        Route::get('/sales-collection', [\App\Http\Controllers\Admin\Report\SalesCollectionController::class, 'index'])->name('collection');
        Route::get('/tax-deduction', [TaxDeductionReportController::class, 'taxdeduction'])->name('taxdeduction');
    });
});
