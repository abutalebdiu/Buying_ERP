<?php

/*
| Routes for screens made by `php artisan erp:make-crud`.
| Loaded inside the admin group of routes/admin.php, so every route here is
| already behind the admin login and the permission check, with the
| `admin.` name prefix. The generator adds one line per table; edit freely.
| After adding routes run `php artisan permission:sync`.
*/

use Illuminate\Support\Facades\Route;

// erp:make-crud:routes
Route::resource('currency', \App\Http\Controllers\Admin\Setting\CurrencyController::class);
Route::resource('exchangerate', \App\Http\Controllers\Admin\Setting\ExchangeRateController::class);
Route::resource('branch', \App\Http\Controllers\Admin\Setting\BranchController::class);
Route::resource('costcenter', \App\Http\Controllers\Admin\Setting\CostCenterController::class);
Route::resource('uom', \App\Http\Controllers\Admin\Setting\UomController::class);
Route::resource('incoterm', \App\Http\Controllers\Admin\Setting\IncotermController::class);
Route::resource('paymentterm', \App\Http\Controllers\Admin\Setting\PaymentTermController::class);
Route::resource('port', \App\Http\Controllers\Admin\Setting\PortController::class);
Route::resource('hscode', \App\Http\Controllers\Admin\Setting\HsCodeController::class);
Route::resource('season', \App\Http\Controllers\Admin\Setting\SeasonController::class);
Route::resource('color', \App\Http\Controllers\Admin\Sample\ColorController::class);
Route::resource('size', \App\Http\Controllers\Admin\Sample\SizeController::class);
Route::resource('sampletype', \App\Http\Controllers\Admin\Sample\SampleTypeController::class);
Route::resource('costhead', \App\Http\Controllers\Admin\Costing\CostHeadController::class);
Route::resource('delayreason', \App\Http\Controllers\Admin\Merchandising\DelayReasonController::class);
Route::resource('defectcode', \App\Http\Controllers\Admin\Quality\DefectCodeController::class);
Route::resource('aqlplan', \App\Http\Controllers\Admin\Quality\AqlPlanController::class);
Route::resource('taxrate', \App\Http\Controllers\Admin\Finance\TaxRateController::class);
Route::resource('assetcategory', \App\Http\Controllers\Admin\Finance\AssetCategoryController::class);
Route::resource('designation', \App\Http\Controllers\Admin\HR\DesignationController::class);
Route::resource('holiday', \App\Http\Controllers\Admin\HR\HolidayController::class);
Route::resource('vehicle', \App\Http\Controllers\Admin\HR\VehicleController::class);
// Parties (buyers, factories, forwarders ...) with their contacts, addresses and bank accounts on one page.
Route::resource('party', \App\Http\Controllers\Admin\Crm\PartyController::class)->except(['destroy']);
Route::post('party/bank/{account}/verify', [\App\Http\Controllers\Admin\Crm\PartyController::class, 'verifyBank'])->name('party.verifybank');
Route::post('party/{party}/portal', [\App\Http\Controllers\Admin\Crm\PartyController::class, 'portal'])->whereNumber('party')->name('party.portal');
Route::resource('partycontact', \App\Http\Controllers\Admin\Crm\PartyContactController::class);
Route::resource('partyaddress', \App\Http\Controllers\Admin\Crm\PartyAddressController::class);
Route::resource('partybankaccount', \App\Http\Controllers\Admin\Crm\PartyBankAccountController::class);
Route::resource('certificate', \App\Http\Controllers\Admin\Crm\CertificateController::class);
Route::resource('buyerbrand', \App\Http\Controllers\Admin\Crm\BuyerBrandController::class);
Route::resource('opportunity', \App\Http\Controllers\Admin\Crm\OpportunityController::class);
Route::resource('communication', \App\Http\Controllers\Admin\Crm\CommunicationController::class);
Route::resource('buyervisitmember', \App\Http\Controllers\Admin\Crm\BuyerVisitMemberController::class);
Route::resource('buyervisitexpense', \App\Http\Controllers\Admin\Crm\BuyerVisitExpenseController::class);
Route::resource('buyervisit', \App\Http\Controllers\Admin\Crm\BuyerVisitController::class);
Route::resource('sizeset', \App\Http\Controllers\Admin\Sample\SizeSetController::class);
Route::resource('sizesetitem', \App\Http\Controllers\Admin\Sample\SizeSetItemController::class);
Route::resource('style', \App\Http\Controllers\Admin\Sample\StyleController::class);
Route::resource('stylecolor', \App\Http\Controllers\Admin\Sample\StyleColorController::class);
Route::resource('techpack', \App\Http\Controllers\Admin\Sample\TechPackController::class);
Route::resource('bom', \App\Http\Controllers\Admin\Sample\BomController::class);
Route::resource('bomitem', \App\Http\Controllers\Admin\Sample\BomItemController::class);
Route::resource('sample', \App\Http\Controllers\Admin\Sample\SampleController::class);
Route::resource('samplecomment', \App\Http\Controllers\Admin\Sample\SampleCommentController::class);
Route::resource('labdip', \App\Http\Controllers\Admin\Sample\LabDipController::class);
Route::resource('trimsapproval', \App\Http\Controllers\Admin\Sample\TrimsApprovalController::class);
Route::resource('commissionrule', \App\Http\Controllers\Admin\Costing\CommissionRuleController::class);
Route::resource('commissionagreement', \App\Http\Controllers\Admin\Costing\CommissionAgreementController::class);
Route::resource('inquiryitem', \App\Http\Controllers\Admin\Costing\InquiryItemController::class);
Route::resource('inquiry', \App\Http\Controllers\Admin\Costing\InquiryController::class);
Route::resource('costsheetitem', \App\Http\Controllers\Admin\Costing\CostSheetItemController::class);
Route::resource('costsheet', \App\Http\Controllers\Admin\Costing\CostSheetController::class);
Route::get('costsheet/{costsheet}/lines/add', [\App\Http\Controllers\Admin\LineEntryController::class, 'costLines'])->name('costsheet.addlines');
Route::post('costsheet/{costsheet}/lines/add', [\App\Http\Controllers\Admin\LineEntryController::class, 'saveCostLines'])->name('costsheet.savelines');
Route::get('inspection/{inspection}/defects/add', [\App\Http\Controllers\Admin\LineEntryController::class, 'defects'])->whereNumber('inspection')->name('inspection.adddefects');
Route::post('inspection/{inspection}/defects/add', [\App\Http\Controllers\Admin\LineEntryController::class, 'saveDefects'])->whereNumber('inspection')->name('inspection.savedefects');
Route::post('costsheet/{costsheet}/copy', [\App\Http\Controllers\Admin\Costing\CostSheetController::class, 'copy'])->name('costsheet.copy');
Route::post('costsheet/{costsheet}/revise', [\App\Http\Controllers\Admin\Costing\CostSheetRevisionController::class, 'store'])->name('costsheet.revise');
Route::get('costsheet/revision/{revision}', [\App\Http\Controllers\Admin\Costing\CostSheetRevisionController::class, 'show'])->name('costsheetrevision.show');
Route::resource('tatemplatetask', \App\Http\Controllers\Admin\Merchandising\TaTemplateTaskController::class);
Route::resource('tatemplate', \App\Http\Controllers\Admin\Merchandising\TaTemplateController::class);
Route::resource('ordersizebreakdown', \App\Http\Controllers\Admin\Merchandising\OrderSizeBreakdownController::class);
Route::resource('orderdelivery', \App\Http\Controllers\Admin\Merchandising\OrderDeliveryController::class);
Route::resource('commissionshare', \App\Http\Controllers\Admin\Merchandising\CommissionShareController::class);
Route::resource('tatask', \App\Http\Controllers\Admin\Merchandising\TaTaskController::class);

// Merchandising on an existing order (design 7.5): the order board, terms, lines, confirmation, T&A plan, revisions.
// The buyer's order itself (replaces the old BDT order form under the export flow, App\Support\OldSales).
Route::controller(\App\Http\Controllers\Admin\Merchandising\OrderEntryController::class)->group(function () {
    Route::get('order-board/new', 'create')->name('ordermerch.create');
    Route::post('order-board/new', 'store')->name('ordermerch.store');
    Route::get('order/{order}/lines', 'edit')->whereNumber('order')->name('ordermerch.editorder');
    Route::put('order/{order}/lines', 'update')->whereNumber('order')->name('ordermerch.updateorder');
});
Route::controller(\App\Http\Controllers\Admin\Merchandising\OrderMerchandisingController::class)->group(function () {
    Route::get('order-board', 'index')->name('ordermerch.index');
    Route::get('order/{order}/merchandising', 'show')->name('ordermerch.show');
    Route::get('order/{order}/merchandising/edit', 'edit')->name('ordermerch.edit');
    Route::put('order/{order}/merchandising', 'update')->name('ordermerch.update');
    Route::get('orderline/{line}/merchandising', 'editLine')->name('ordermerch.editline');
    Route::put('orderline/{line}/merchandising', 'updateLine')->name('ordermerch.updateline');
    Route::post('order/{order}/confirm', 'confirm')->name('ordermerch.confirm');
    Route::post('order/{order}/order-status', 'status')->name('ordermerch.status');
    Route::post('order/{order}/ta-plan', 'taPlan')->name('ordermerch.taplan');
    Route::get('orderrevision/{revision}', 'revision')->name('ordermerch.revision');
    Route::post('orderrevision/{revision}/approve', 'approveRevision')->name('ordermerch.approverevision');
});
Route::resource('factoryevaluation', \App\Http\Controllers\Admin\Sourcing\FactoryEvaluationController::class);
Route::resource('complianceaudit', \App\Http\Controllers\Admin\Sourcing\ComplianceAuditController::class);
Route::resource('rfq', \App\Http\Controllers\Admin\Sourcing\RfqController::class);
Route::resource('rfqquote', \App\Http\Controllers\Admin\Sourcing\RfqQuoteController::class);
Route::resource('comparativestatement', \App\Http\Controllers\Admin\Sourcing\ComparativeStatementController::class);
Route::resource('nomination', \App\Http\Controllers\Admin\Sourcing\NominationController::class);
Route::resource('factorypo', \App\Http\Controllers\Admin\Sourcing\FactoryPoController::class);
Route::resource('factorypoline', \App\Http\Controllers\Admin\Sourcing\FactoryPoLineController::class);
Route::resource('materialbooking', \App\Http\Controllers\Admin\Sourcing\MaterialBookingController::class);
Route::resource('productionupdate', \App\Http\Controllers\Admin\Sourcing\ProductionUpdateController::class);
// Sourcing steps that are not a plain form (design 7.6).
Route::controller(\App\Http\Controllers\Admin\Sourcing\SourcingFlowController::class)->group(function () {
    Route::post('comparativestatement/{statement}/approve', 'approveStatement')->name('sourcing.approvestatement');
    Route::post('comparativestatement/{statement}/make-po', 'makePo')->name('sourcing.makepo');
    Route::post('factorypo/{po}/stage', 'moveStage')->name('sourcing.postage');
});
Route::resource('inspection', \App\Http\Controllers\Admin\Quality\InspectionController::class);
Route::resource('labtest', \App\Http\Controllers\Admin\Quality\LabTestController::class);
Route::resource('capa', \App\Http\Controllers\Admin\Quality\CapaController::class);
Route::resource('inspectiondefect', \App\Http\Controllers\Admin\Quality\InspectionDefectController::class);
// QC step that is not a plain form (design 7.7): finish an inspection and work out pass or fail.
Route::get('find', \App\Http\Controllers\Admin\FindController::class)->middleware('throttle:120,1')->name('find');
// Phone pages for the factory floor: tap to count defects, camera photos, quick production entry.
Route::get('on-floor', [\App\Http\Controllers\Admin\Quality\FloorController::class, 'index'])->name('floor.index');
Route::get('on-floor/inspection/{inspection}', [\App\Http\Controllers\Admin\Quality\FloorController::class, 'inspection'])->whereNumber('inspection')->name('floor.inspection');
Route::post('on-floor/inspection/{inspection}/tap', [\App\Http\Controllers\Admin\Quality\FloorController::class, 'tap'])->whereNumber('inspection')->middleware('throttle:240,1')->name('floor.tap');
Route::get('on-floor/production', [\App\Http\Controllers\Admin\Quality\FloorController::class, 'production'])->name('floor.production');
Route::post('on-floor/production', [\App\Http\Controllers\Admin\Quality\FloorController::class, 'saveProduction'])->name('floor.saveproduction');
Route::post('inspection/{inspection}/finish', [\App\Http\Controllers\Admin\Quality\QcFlowController::class, 'finish'])->name('quality.finishinspection');
Route::resource('bin', \App\Http\Controllers\Admin\Inventory\BinController::class);
Route::resource('lot', \App\Http\Controllers\Admin\Inventory\LotController::class);
Route::resource('grn', \App\Http\Controllers\Admin\Inventory\GrnController::class);
Route::resource('grnline', \App\Http\Controllers\Admin\Inventory\GrnLineController::class);
Route::resource('invoicematch', \App\Http\Controllers\Admin\Inventory\InvoiceMatchController::class);
Route::resource('stocktransfer', \App\Http\Controllers\Admin\Inventory\StockTransferController::class);
Route::resource('stocktransferline', \App\Http\Controllers\Admin\Inventory\StockTransferLineController::class);
Route::resource('stocktake', \App\Http\Controllers\Admin\Inventory\StocktakeController::class);
Route::resource('stocktakeline', \App\Http\Controllers\Admin\Inventory\StocktakeLineController::class);
Route::resource('reservation', \App\Http\Controllers\Admin\Inventory\ReservationController::class);
Route::post('grn/{grn}/post', [\App\Http\Controllers\Admin\Inventory\InventoryFlowController::class, 'postGrn'])->name('inventory.postgrn');
Route::post('grn/{grn}/cancel', [\App\Http\Controllers\Admin\Inventory\InventoryFlowController::class, 'cancelGrn'])->name('inventory.cancelgrn');
Route::post('stocktransfer/{stocktransfer}/post', [\App\Http\Controllers\Admin\Inventory\InventoryFlowController::class, 'postTransfer'])->name('inventory.posttransfer');
Route::post('stocktake/{stocktake}/fill', [\App\Http\Controllers\Admin\Inventory\InventoryFlowController::class, 'fillStocktake'])->name('inventory.fillstocktake');
Route::post('stocktake/{stocktake}/post', [\App\Http\Controllers\Admin\Inventory\InventoryFlowController::class, 'postStocktake'])->name('inventory.poststocktake');
Route::post('reservation/{reservation}/release', [\App\Http\Controllers\Admin\Inventory\InventoryFlowController::class, 'releaseReservation'])->name('inventory.releasereservation');
Route::get('inventory/stock', [\App\Http\Controllers\Admin\Inventory\InventoryFlowController::class, 'stock'])->name('inventory.stock');
Route::get('inventory/movements', [\App\Http\Controllers\Admin\Inventory\InventoryFlowController::class, 'movements'])->name('inventory.movements');
Route::get('warehouse/{warehouse}/stock', [\App\Http\Controllers\Admin\Inventory\InventoryFlowController::class, 'warehouse'])->name('inventory.warehouse');
Route::resource('shipment', \App\Http\Controllers\Admin\Commercial\ShipmentController::class);
Route::resource('commercialinvoice', \App\Http\Controllers\Admin\Commercial\CommercialInvoiceController::class);
Route::resource('packinglist', \App\Http\Controllers\Admin\Commercial\PackingListController::class);
Route::resource('proformainvoice', \App\Http\Controllers\Admin\Commercial\ProformaInvoiceController::class);
Route::resource('salescontract', \App\Http\Controllers\Admin\Commercial\SalesContractController::class);
Route::resource('expform', \App\Http\Controllers\Admin\Commercial\ExpFormController::class);
Route::resource('exportdeclaration', \App\Http\Controllers\Admin\Commercial\ExportDeclarationController::class);
Route::resource('coorecord', \App\Http\Controllers\Admin\Commercial\CooRecordController::class);
Route::resource('shippinginstruction', \App\Http\Controllers\Admin\Commercial\ShippingInstructionController::class);
Route::resource('permit', \App\Http\Controllers\Admin\Commercial\PermitController::class);
Route::resource('shipmentline', \App\Http\Controllers\Admin\Commercial\ShipmentLineController::class);
Route::resource('ciline', \App\Http\Controllers\Admin\Commercial\CiLineController::class);
Route::resource('carton', \App\Http\Controllers\Admin\Commercial\CartonController::class);
Route::resource('docchecklist', \App\Http\Controllers\Admin\Commercial\DocChecklistController::class);
Route::resource('salescontractorder', \App\Http\Controllers\Admin\Commercial\SalesContractOrderController::class);
Route::post('shipment/{shipment}/ship', [\App\Http\Controllers\Admin\Commercial\CommercialFlowController::class, 'ship'])->name('commercial.ship');
Route::post('shipment/{shipment}/cancel', [\App\Http\Controllers\Admin\Commercial\CommercialFlowController::class, 'cancelShipment'])->name('commercial.cancelshipment');
Route::post('shipment/{shipment}/checklist', [\App\Http\Controllers\Admin\Commercial\CommercialFlowController::class, 'fillChecklist'])->name('commercial.fillchecklist');
Route::post('commercialinvoice/{commercialinvoice}/finalize', [\App\Http\Controllers\Admin\Commercial\CommercialFlowController::class, 'finalizeCi'])->name('commercial.finalizeci');
Route::get('proformainvoice/{proformainvoice}/print', [\App\Http\Controllers\Admin\Commercial\CommercialFlowController::class, 'printPi'])->name('commercial.printpi');
Route::get('commercialinvoice/{commercialinvoice}/print', [\App\Http\Controllers\Admin\Commercial\CommercialFlowController::class, 'printCi'])->name('commercial.printci');
Route::get('packinglist/{packinglist}/print', [\App\Http\Controllers\Admin\Commercial\CommercialFlowController::class, 'printPl'])->name('commercial.printpl');
Route::get('commercial/desk', [\App\Http\Controllers\Admin\Commercial\CommercialFlowController::class, 'desk'])->name('commercial.desk');
Route::resource('booking', \App\Http\Controllers\Admin\Logistics\BookingController::class);
Route::resource('container', \App\Http\Controllers\Admin\Logistics\ContainerController::class);
Route::resource('shipmentevent', \App\Http\Controllers\Admin\Logistics\ShipmentEventController::class);
Route::resource('freightbill', \App\Http\Controllers\Admin\Logistics\FreightBillController::class);
Route::get('logistics/tracking', [\App\Http\Controllers\Admin\Logistics\TrackingController::class, 'board'])->name('logistics.tracking');
Route::get('lc-desk', [\App\Http\Controllers\Admin\Lc\LcDeskController::class, 'desk'])->name('lc.desk');
Route::post('lc-desk/settings', [\App\Http\Controllers\Admin\Lc\LcDeskController::class, 'settings'])->name('lc.desk.settings');
Route::resource('lc', \App\Http\Controllers\Admin\Lc\LcController::class);
Route::resource('lcorder', \App\Http\Controllers\Admin\Lc\LcOrderController::class);
Route::resource('lcamendment', \App\Http\Controllers\Admin\Lc\LcAmendmentController::class);
Route::resource('btblc', \App\Http\Controllers\Admin\Lc\BtbLcController::class);
Route::resource('btbacceptance', \App\Http\Controllers\Admin\Lc\BtbAcceptanceController::class);
Route::resource('lcdocumentsubmission', \App\Http\Controllers\Admin\Lc\LcDocumentSubmissionController::class);
Route::resource('discrepancy', \App\Http\Controllers\Admin\Lc\DiscrepancyController::class);
Route::resource('bankfacility', \App\Http\Controllers\Admin\Lc\BankFacilityController::class);
Route::resource('exportloan', \App\Http\Controllers\Admin\Lc\ExportLoanController::class);
Route::get('commission-desk', [\App\Http\Controllers\Admin\Realization\IncomeDeskController::class, 'desk'])->name('income.desk');
Route::post('commission-desk/settings', [\App\Http\Controllers\Admin\Realization\IncomeDeskController::class, 'settings'])->name('income.desk.settings');
Route::resource('commissionreceiptallocation', \App\Http\Controllers\Admin\Realization\CommissionReceiptAllocationController::class);
Route::resource('realizationdistribution', \App\Http\Controllers\Admin\Realization\RealizationDistributionController::class);
Route::resource('factorypayable', \App\Http\Controllers\Admin\Realization\FactoryPayableController::class);
Route::resource('commissioninvoice', \App\Http\Controllers\Admin\Realization\CommissionInvoiceController::class);
Route::resource('commissionreceipt', \App\Http\Controllers\Admin\Realization\CommissionReceiptController::class);
Route::resource('billsubmission', \App\Http\Controllers\Admin\Realization\BillSubmissionController::class);
Route::resource('realization', \App\Http\Controllers\Admin\Realization\RealizationController::class);
Route::resource('claimline', \App\Http\Controllers\Admin\Claim\ClaimLineController::class);
Route::resource('factoryrecovery', \App\Http\Controllers\Admin\Claim\FactoryRecoveryController::class);
Route::resource('creditdebitnote', \App\Http\Controllers\Admin\Claim\CreditDebitNoteController::class);
Route::resource('buyerclaim', \App\Http\Controllers\Admin\Claim\BuyerClaimController::class);
Route::resource('postingrule', \App\Http\Controllers\Admin\Finance\PostingRuleController::class);
Route::resource('periodlock', \App\Http\Controllers\Admin\Finance\PeriodLockController::class);
Route::resource('fxrevaluation', \App\Http\Controllers\Admin\Finance\FxRevaluationController::class);
Route::resource('postcosting', \App\Http\Controllers\Admin\Finance\PostCostingController::class);
Route::resource('bankstatementline', \App\Http\Controllers\Admin\Finance\BankStatementLineController::class);
// Finance & accounting (design 7.13): the desk, order profit and matching bank statements to the ledger.
Route::controller(\App\Http\Controllers\Admin\Finance\FinanceDeskController::class)->group(function () {
    Route::get('finance-desk', 'desk')->name('finance.desk');
    Route::post('finance-desk/settings', 'settings')->name('finance.desk.settings');
    Route::post('finance-desk/repost', 'repost')->name('finance.desk.repost');
    Route::get('finance/order-profit', 'orderProfit')->name('finance.orderprofit');
    Route::post('finance/order/{order}/fill-costing', 'fillCosting')->whereNumber('order')->name('finance.fillcosting');
});
Route::controller(\App\Http\Controllers\Admin\Finance\StatementMatchController::class)->group(function () {
    Route::post('reconciliation/{reconciliation}/statement/match', 'match')->whereNumber('reconciliation')->name('finance.statement.match');
    Route::post('statement-line/{line}/unmatch', 'unmatch')->whereNumber('line')->name('finance.statement.unmatch');
});
Route::resource('budget', \App\Http\Controllers\Admin\Budget\BudgetController::class);
Route::resource('cashforecast', \App\Http\Controllers\Admin\Budget\CashForecastController::class);
// Budget & treasury (design 7.14): a budget's lines, approval and copies, budget against actual, the Treasury Desk.
Route::controller(\App\Http\Controllers\Admin\Budget\BudgetDeskController::class)->group(function () {
    Route::post('budget/{budget}/lines', 'lines')->whereNumber('budget')->name('budgetdesk.lines');
    Route::post('budget/{budget}/fill', 'fill')->whereNumber('budget')->name('budgetdesk.fill');
    Route::post('budget/{budget}/approve', 'approve')->whereNumber('budget')->name('budgetdesk.approve');
    Route::post('budget/{budget}/copy', 'copy')->whereNumber('budget')->name('budgetdesk.copy');
    Route::get('budget-report', 'report')->name('budgetdesk.report');
    Route::get('treasury-desk', 'treasury')->name('treasury.desk');
    Route::post('treasury-desk/settings', 'settings')->name('treasury.settings');
});
Route::resource('jobpost', \App\Http\Controllers\Admin\HR\JobPostController::class);
Route::resource('applicant', \App\Http\Controllers\Admin\HR\ApplicantController::class);
Route::resource('performancereview', \App\Http\Controllers\Admin\HR\PerformanceReviewController::class);
Route::resource('travelrequest', \App\Http\Controllers\Admin\HR\TravelRequestController::class);
Route::resource('assetcustody', \App\Http\Controllers\Admin\Asset\AssetCustodyController::class);
Route::resource('assetmaintenance', \App\Http\Controllers\Admin\Asset\AssetMaintenanceController::class);
// HR & admin (design 7.15): the desk, who holds which asset, CVs and hiring, review finalising, trip approval and settlement, weekly offs.
Route::controller(\App\Http\Controllers\Admin\HR\HrDeskController::class)->group(function () {
    Route::get('hr-desk', 'desk')->name('hrdesk.index');
    Route::post('hr-desk/settings', 'settings')->name('hrdesk.settings');
    Route::get('asset-custody-report', 'custody')->name('hrdesk.custody');
    Route::post('assetcustody/{custody}/return', 'giveBack')->whereNumber('custody')->name('hrdesk.return');
    Route::post('applicant/{applicant}/cv', 'uploadCv')->whereNumber('applicant')->name('hrdesk.cvupload');
    Route::get('applicant/{applicant}/cv', 'cv')->whereNumber('applicant')->name('hrdesk.cv');
    Route::post('applicant/{applicant}/hire', 'hire')->whereNumber('applicant')->name('hrdesk.hire');
    Route::post('performancereview/{review}/finalise', 'finalise')->whereNumber('review')->name('hrdesk.finalise');
    Route::post('travelrequest/{trip}/approve', 'approve')->whereNumber('trip')->name('hrdesk.tripapprove');
    Route::post('travelrequest/{trip}/reject', 'reject')->whereNumber('trip')->name('hrdesk.tripreject');
    Route::post('travelrequest/{trip}/cancel', 'cancel')->whereNumber('trip')->name('hrdesk.tripcancel');
    Route::post('travelrequest/{trip}/settle', 'settle')->whereNumber('trip')->name('hrdesk.tripsettle');
    Route::post('holiday/weekly', 'weekly')->name('hrdesk.weekly');
});
// Dashboard, security & integration (design 7.16): the management dashboard, KPI targets, saved views, report emails,
// the Security Desk and My Security, CSV imports, the integration log and backups.
Route::get('management-dashboard', [\App\Http\Controllers\Admin\Dashboard\BoardController::class, 'index'])->name('board.index');
Route::post('management-dashboard/settings', [\App\Http\Controllers\Admin\Dashboard\BoardController::class, 'settings'])->name('board.settings');
Route::resource('kpitarget', \App\Http\Controllers\Admin\Dashboard\KpiTargetController::class);
Route::resource('reportschedule', \App\Http\Controllers\Admin\Dashboard\ReportScheduleController::class);
Route::post('reportschedule/{reportschedule}/send', [\App\Http\Controllers\Admin\Dashboard\ReportScheduleController::class, 'send'])->whereNumber('reportschedule')->name('reportschedule.send');
Route::get('reportschedule/{reportschedule}/preview', [\App\Http\Controllers\Admin\Dashboard\ReportScheduleController::class, 'preview'])->whereNumber('reportschedule')->name('reportschedule.preview');
Route::resource('savedview', \App\Http\Controllers\Admin\Dashboard\SavedReportController::class)->except(['create'])->parameters(['savedview' => 'savedreport']);
Route::get('savedview/{savedreport}/open', [\App\Http\Controllers\Admin\Dashboard\SavedReportController::class, 'open'])->whereNumber('savedreport')->name('savedview.open');
Route::resource('dataimport', \App\Http\Controllers\Admin\System\DataImportController::class)->only(['index', 'create', 'store', 'show', 'destroy']);
Route::post('dataimport/{dataimport}/run', [\App\Http\Controllers\Admin\System\DataImportController::class, 'run'])->whereNumber('dataimport')->name('dataimport.run');
Route::get('dataimport/template/{type}', [\App\Http\Controllers\Admin\System\DataImportController::class, 'template'])->name('dataimport.template');
Route::resource('integrationlog', \App\Http\Controllers\Admin\System\IntegrationLogController::class)->only(['index', 'show']);
Route::resource('backup', \App\Http\Controllers\Admin\System\BackupLogController::class)->only(['index', 'show'])->parameters(['backup' => 'backuplog']);
Route::post('backup/run', [\App\Http\Controllers\Admin\System\BackupLogController::class, 'run'])->name('backup.run');
Route::post('backup/settings', [\App\Http\Controllers\Admin\System\BackupLogController::class, 'settings'])->name('backup.settings');
Route::get('backup/{backuplog}/download', [\App\Http\Controllers\Admin\System\BackupLogController::class, 'download'])->whereNumber('backuplog')->name('backup.download');
Route::post('backup/offsite', [\App\Http\Controllers\Admin\System\BackupLogController::class, 'offsite'])->name('backup.offsite');
Route::post('backup/offsite/test', [\App\Http\Controllers\Admin\System\BackupLogController::class, 'offsiteTest'])->name('backup.offsitetest');
Route::post('backup/{backuplog}/send-again', [\App\Http\Controllers\Admin\System\BackupLogController::class, 'sendAgain'])->whereNumber('backuplog')->name('backup.sendagain');
Route::post('backup/{backuplog}/check', [\App\Http\Controllers\Admin\System\BackupLogController::class, 'check'])->whereNumber('backuplog')->name('backup.check');
// System Health: the go-live check (PHP, .env, folders, database, cron, backups), read-only.
Route::get('system-health', [\App\Http\Controllers\Admin\System\SystemHealthController::class, 'index'])->name('systemhealth.index');
Route::controller(\App\Http\Controllers\Admin\System\SecurityDeskController::class)->group(function () {
    Route::get('security-desk', 'desk')->name('security.desk');
    Route::post('security-desk/settings', 'settings')->name('security.settings');
    Route::post('security-desk/session/{session}/end', 'endSession')->whereNumber('session')->name('security.endsession');
    Route::post('security-desk/user/{admin}/sign-out', 'signOut')->whereNumber('admin')->name('security.signout');
    Route::post('security-desk/user/{admin}/two-step-reset', 'mfaReset')->whereNumber('admin')->name('security.mfareset');
});
// My Security: every signed-in user, for themselves only (AdminPermissionMiddleware::ALWAYS_ALLOWED).
Route::controller(\App\Http\Controllers\Admin\System\MySecurityController::class)->group(function () {
    Route::get('my-security', 'index')->name('mysecurity.index');
    Route::post('my-security/two-step/start', 'start')->name('mysecurity.mfastart');
    Route::post('my-security/two-step/confirm', 'confirm')->name('mysecurity.mfaconfirm');
    Route::post('my-security/two-step/new-codes', 'codes')->name('mysecurity.mfacodes');
    Route::post('my-security/two-step/off', 'off')->name('mysecurity.mfaoff');
    Route::post('my-security/session/{session}/end', 'endSession')->whereNumber('session')->name('mysecurity.endsession');
    Route::post('my-security/sessions/end-others', 'endOthers')->name('mysecurity.endothers');
});

// Files on records (photos, scanned papers, reports). The controller checks the parent record's own
// show / update permission, so these three need no role grant of their own.
Route::post('attachment/{type}/{id}', [\App\Http\Controllers\Admin\System\AttachmentController::class, 'store'])->where(['type' => '[a-z]+', 'id' => '[0-9]+'])->name('attachment.store');
Route::get('attachment/{attachment}/open', [\App\Http\Controllers\Admin\System\AttachmentController::class, 'download'])->whereNumber('attachment')->name('attachment.download');
Route::delete('attachment/{attachment}', [\App\Http\Controllers\Admin\System\AttachmentController::class, 'destroy'])->whereNumber('attachment')->name('attachment.destroy');
Route::post('attachment/{attachment}/portal', [\App\Http\Controllers\Admin\System\AttachmentController::class, 'portal'])->whereNumber('attachment')->name('attachment.portal');

// My Approvals: what waits for me, and what I made that waits for someone else (filtered by permission inside).
Route::get('my-approvals', [\App\Http\Controllers\Admin\System\MyApprovalsController::class, 'index'])->name('myapprovals.index');

// Faster order entry from the order page: colour x size grid per line, several deliveries at once.
Route::controller(\App\Http\Controllers\Admin\Merchandising\OrderGridController::class)->group(function () {
    Route::get('orderline/{line}/size-grid', 'sizeGrid')->whereNumber('line')->name('ordermerch.sizegrid');
    Route::put('orderline/{line}/size-grid', 'saveSizeGrid')->whereNumber('line')->name('ordermerch.savesizegrid');
    Route::get('order/{order}/deliveries/add', 'deliveries')->whereNumber('order')->name('ordermerch.deliveries');
    Route::post('order/{order}/deliveries/add', 'saveDeliveries')->whereNumber('order')->name('ordermerch.savedeliveries');
});
