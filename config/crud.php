<?php

/*
| ibex/crud-generator settings. The project's own command `php artisan erp:make-crud`
| uses the stubs in resources/stubs/crud, which follow this project's admin screens
| (admin layout, x-form-card / x-form-field, ajax table with PDF/Excel export,
| entry/edit/deleted ids, soft delete). See docs/plan/CRUD_Generator.md.
*/

return [
    'stub_path' => resource_path('stubs/crud/'),

    'layout' => 'admin.layouts.app',

    // Look of the generated screens: 'a' (light cards) or 'b' (coloured header band).
    // Changing it restyles every generated screen at once, no need to generate again.
    'style' => env('ERP_CRUD_STYLE', 'a'),

    'model' => [
        'namespace' => 'App\Models',

        // Never shown on a form: keys, audit trail and lifecycle columns.
        'unwantedColumns' => [
            'id', 'uuid', 'ulid', 'password', 'email_verified_at', 'remember_token',
            'created_at', 'updated_at', 'deleted_at',
            'entry_id', 'edit_id', 'edit_at', 'deleted_id', 'status',
        ],
    ],

    'controller' => [
        'namespace' => 'App\Http\Controllers\Admin',
        'apiNamespace' => 'App\Http\Controllers\Api',
    ],

    'resources' => [
        'namespace' => 'App\Http\Resources',
    ],

    'livewire' => [
        'namespace' => 'App\Livewire',
    ],

    'request' => [
        'namespace' => 'App\Http\Requests\Admin',
    ],

    // Sidebar heading per module. Used by erp:make-crud.
    'module_labels' => [
        'Asset' => 'Admin & Assets',
        'Realization' => 'Commission & Export Money',
        'Claim' => 'Claims & Notes',
        'Logistics' => 'Logistics & Tracking',
        'Commercial' => 'Export Documents & Customs',
        'Inventory' => 'Inventory & Warehouse',
        'Setting' => 'ERP Setup',
        'Lc' => 'LC & Banking',
        'HR' => 'HR & Admin',
        'Crm' => 'Party & CRM',
        'Sample' => 'Product & Sample',
        'Costing' => 'Costing & Commission',
        'Quality' => 'QC & Compliance',
        'Finance' => 'Finance & Accounting',
        'Budget' => 'Budget & Treasury',
    ],

    // Icon per module in the sidebar (Bootstrap Icons). Used by erp:make-crud.
    'module_icons' => [
        'Asset' => 'bi bi-pc-display',
        'Setting' => 'bi bi-gear',
        'Crm' => 'bi bi-person-lines-fill',
        'Sample' => 'bi bi-palette',
        'Costing' => 'bi bi-calculator',
        'Merchandising' => 'bi bi-bag',
        'Sourcing' => 'bi bi-truck',
        'Production' => 'bi bi-diagram-3',
        'Quality' => 'bi bi-patch-check',
        'Inventory' => 'bi bi-box-seam',
        'Commercial' => 'bi bi-file-earmark-text',
        'Lc' => 'bi bi-bank',
        'Logistics' => 'bi bi-airplane',
        'Claim' => 'bi bi-arrow-return-left',
        'Realization' => 'bi bi-cash-coin',
        'Finance' => 'bi bi-journal-text',
        'Budget' => 'bi bi-pie-chart',
        'HR' => 'bi bi-people',
        'Admin' => 'bi bi-building-gear',
    ],

    /*
    | Business rules on top of the table. Columns named here are required on
    | the form even when the table allows null.
    */
    'required_columns' => [
        // HR & admin (design 7.15).
        'job_posts.title', 'job_posts.department_id', 'job_posts.employment_type', 'job_posts.vacancies', 'job_posts.opens_on', 'job_posts.closes_on',
        'applicants.job_post_id', 'applicants.applied_on', 'applicants.name', 'applicants.phone', 'applicants.source',
        'performance_reviews.employee_id', 'performance_reviews.reviewer_id', 'performance_reviews.period', 'performance_reviews.reviewed_on',
        'asset_custodies.asset_id', 'asset_custodies.employee_id', 'asset_custodies.qty', 'asset_custodies.given_on', 'asset_custodies.condition_out',
        'asset_maintenances.asset_id', 'asset_maintenances.type', 'asset_maintenances.serviced_on', 'asset_maintenances.work_done',
        'travel_requests.employee_id', 'travel_requests.purpose', 'travel_requests.destination', 'travel_requests.from_on', 'travel_requests.to_on', 'travel_requests.travel_mode',
        'vehicles.model', 'vehicles.fuel_type', 'holidays.name', 'holidays.type',
        // Budget & treasury (design 7.14).
        'budgets.financial_year_id', 'budgets.name',
        'cash_forecasts.forecast_on', 'cash_forecasts.direction', 'cash_forecasts.description', 'cash_forecasts.currency_id',
        'cash_forecasts.amount', 'cash_forecasts.exchange_rate', 'cash_forecasts.probability',
        // Finance & accounting (design 7.13).
        'posting_rules.event', 'posting_rules.business_model', 'posting_rules.money_path',
        'period_locks.financial_year_id', 'period_locks.month',
        'fx_revaluations.revalued_on', 'fx_revaluations.currency_id', 'fx_revaluations.ledger_account_id', 'fx_revaluations.rate',
        'tax_rates.tax_type', 'tax_rates.effective_from',
        'post_costings.order_id', 'post_costings.cost_head_id', 'post_costings.planned', 'post_costings.currency_id', 'post_costings.exchange_rate',
        'bank_statement_lines.bank_reconciliation_id', 'bank_statement_lines.line_on', 'bank_statement_lines.description',
        // Commission income, export money & claims (design 7.12).
        'commission_invoices.payer_id', 'commission_invoices.order_id', 'commission_invoices.shipment_id', 'commission_invoices.invoice_on',
        'commission_receipts.payer_id', 'commission_receipts.account_id', 'commission_receipts.received_on', 'commission_receipts.currency_id',
        'commission_receipt_allocations.commission_invoice_id',
        'bill_submissions.commercial_invoice_id', 'bill_submissions.payment_mode', 'bill_submissions.submitted_on',
        'realizations.commercial_invoice_id', 'realizations.value_on', 'realization_distributions.head',
        'factory_payables.factory_id', 'factory_payables.order_id',
        'buyer_claims.buyer_id', 'buyer_claims.order_id', 'buyer_claims.claim_type', 'buyer_claims.claimed_on', 'buyer_claims.description',
        'claim_lines.order_detail_id', 'credit_debit_notes.note_type', 'credit_debit_notes.party_id', 'credit_debit_notes.issued_on', 'credit_debit_notes.reason',
        'factory_recoveries.factory_id', 'factory_recoveries.method', 'factory_recoveries.recovered_on',
        // LC & banking (design 7.11).
        'lcs.kind', 'lcs.buyer_id', 'lcs.issuing_bank', 'lcs.lc_type', 'lcs.currency_id', 'lcs.issued_on', 'lcs.expires_on', 'lcs.last_ship_on',
        'lc_orders.order_id', 'lc_amendments.amended_on', 'lc_amendments.changes',
        'btb_lcs.supplier_id', 'btb_lcs.currency_id', 'btb_lcs.issued_on', 'btb_lcs.expires_on',
        'btb_acceptances.bill_no', 'btb_acceptances.docs_received_on',
        'lc_document_submissions.lc_id', 'lc_document_submissions.commercial_invoice_id', 'lc_document_submissions.submitted_on',
        'discrepancies.kind', 'discrepancies.description',
        'bank_facilities.bank_name', 'bank_facilities.facility_type', 'bank_facilities.currency_id', 'bank_facilities.valid_until',
        'export_loans.bank_facility_id', 'export_loans.currency_id', 'export_loans.disbursed_on', 'export_loans.due_on',
        // Logistics & shipment tracking (design 7.10).
        'bookings.shipment_id', 'bookings.forwarder_id', 'bookings.booking_no', 'bookings.booked_on',
        'containers.shipment_id', 'containers.container_no', 'containers.seal_no', 'containers.size', 'containers.cbm',
        'shipment_events.shipment_id', 'shipment_events.event', 'shipment_events.happened_at',
        'freight_bills.shipment_id', 'freight_bills.vendor_id', 'freight_bills.cost_head_id', 'freight_bills.bill_no', 'freight_bills.bill_on',
        'freight_bills.amount', 'freight_bills.currency_id', 'freight_bills.exchange_rate',
        // Export documents, EXP & customs (design 7.9).
        'sales_contracts.buyer_id', 'sales_contracts.contract_on', 'sales_contracts.currency_id', 'sales_contracts.exchange_rate', 'sales_contracts.value', 'sales_contracts.expires_on',
        'sales_contract_orders.order_id', 'sales_contract_orders.value',
        'proforma_invoices.buyer_id', 'proforma_invoices.order_id', 'proforma_invoices.pi_date',
        'shipments.buyer_id', 'shipments.business_model', 'shipments.ship_mode', 'shipments.loading_port_id', 'shipments.discharge_port_id', 'shipments.ex_factory_on',
        'shipment_lines.order_detail_id', 'shipment_lines.qty',
        'commercial_invoices.shipment_id', 'commercial_invoices.ci_date', 'commercial_invoices.currency_id', 'commercial_invoices.exchange_rate',
        'ci_lines.order_detail_id', 'ci_lines.qty',
        'packing_lists.shipment_id',
        'cartons.carton_from', 'cartons.carton_to', 'cartons.order_detail_id', 'cartons.pcs_per_carton', 'cartons.net_kg', 'cartons.gross_kg', 'cartons.dims',
        'coo_records.shipment_id', 'coo_records.type', 'coo_records.number', 'coo_records.issued_on',
        'shipping_instructions.shipment_id', 'shipping_instructions.sent_on', 'shipping_instructions.consignee',
        'doc_checklists.shipment_id', 'doc_checklists.doc_type',
        'exp_forms.shipment_id', 'exp_forms.commercial_invoice_id', 'exp_forms.issued_on',
        'export_declarations.shipment_id', 'export_declarations.number', 'export_declarations.declared_on', 'export_declarations.customs_station', 'export_declarations.assessed_value',
        'permits.permit_type', 'permits.number', 'permits.related_type', 'permits.issued_on',
        // Inventory & warehouse.
        'bins.warehouse_id', 'bins.code', 'lots.product_id', 'lots.code', 'lots.received_on',
        'grns.warehouse_id', 'grns.supplier_id', 'grns.received_on', 'grn_lines.product_id', 'grn_lines.qty',
        'invoice_matches.purchase_id', 'invoice_matches.grn_id', 'invoice_matches.bill_no', 'invoice_matches.bill_on', 'invoice_matches.bill_amount',
        'stock_transfers.from_warehouse_id', 'stock_transfers.to_warehouse_id', 'stock_transfers.transfer_on', 'stock_transfer_lines.product_id', 'stock_transfer_lines.qty',
        'stocktakes.warehouse_id', 'stocktakes.counted_on', 'stocktake_lines.product_id',
        'reservations.product_id', 'reservations.warehouse_id', 'reservations.order_id', 'reservations.qty',
        // QC & compliance.
        'aql_plans.inspection_level', 'aql_plans.aql_critical', 'aql_plans.aql_major', 'aql_plans.aql_minor', 'defect_codes.severity',
        'inspections.order_id', 'inspections.factory_id', 'inspections.type', 'inspections.inspected_on', 'inspections.inspector_id', 'inspections.aql_plan_id', 'inspections.lot_qty',
        'inspection_defects.inspection_id', 'inspection_defects.defect_code_id', 'inspection_defects.qty',
        'capas.inspection_id', 'capas.action', 'capas.owner_id', 'capas.due_on',
        'lab_tests.style_id', 'lab_tests.lab_id', 'lab_tests.test_type', 'lab_tests.sent_on', 'lab_tests.result',
        'name', 'title',
        // Costing, inquiry & commission.
        'cost_sheets.style_id', 'cost_sheets.buyer_id', 'cost_sheets.business_model', 'cost_sheets.currency_id', 'cost_sheets.exchange_rate', 'cost_sheets.qty', 'cost_sheets.final_price',
        'cost_sheet_items.cost_head_id', 'cost_sheet_items.consumption', 'cost_sheet_items.unit_price',
        'inquiries.buyer_id', 'inquiries.received_on', 'inquiry_items.style_id', 'inquiry_items.qty', 'inquiry_items.uom_id',
        'commission_agreements.buyer_id', 'commission_agreements.money_path', 'commission_agreements.basis', 'commission_agreements.rate', 'commission_agreements.currency_id', 'commission_agreements.valid_from',
        'commission_rules.scope', 'commission_rules.basis', 'commission_rules.rate', 'commission_rules.priority',
        // Merchandising & order.
        'order_deliveries.order_id', 'order_deliveries.delivery_no', 'order_deliveries.ex_factory_on', 'order_deliveries.qty', 'order_deliveries.ship_mode',
        'order_size_breakdowns.color_id', 'order_size_breakdowns.size_id', 'order_size_breakdowns.qty',
        'ta_templates.business_model', 'ta_templates.lead_days',
        'ta_template_tasks.base', 'ta_template_tasks.offset_days', 'ta_template_tasks.sort',
        'ta_tasks.order_id', 'ta_tasks.planned_on',
        'commission_shares.order_id', 'commission_shares.party_type', 'commission_shares.party_id', 'commission_shares.basis', 'commission_shares.rate',
        // Party & CRM: a contact, address or bank account always belongs to a party.
        'party_contacts.user_id', 'party_addresses.user_id', 'party_addresses.type', 'party_addresses.address',
        'party_bank_accounts.user_id', 'party_bank_accounts.bank_name', 'party_bank_accounts.account_name', 'party_bank_accounts.account_no',
        'certificates.holder_type', 'certificates.holder_id', 'certificates.type', 'certificates.number',
        'buyer_brands.buyer_id', 'communications.related_type', 'communications.related_id', 'communications.type',
        'communications.subject', 'communications.happened_at', 'buyer_visits.buyer_id', 'buyer_visits.arrive_on',
        'buyer_visit_expenses.spent_on', 'buyer_visit_expenses.currency_id', 'opportunities.currency_id',
        // Product, style & sample.
        'size_set_items.size_id', 'size_set_items.sort',
        'styles.style_no', 'styles.buyer_id', 'styles.uom_id', 'style_colors.color_id',
        'tech_packs.style_id', 'tech_packs.version', 'tech_packs.received_on',
        'boms.style_id', 'boms.version', 'bom_items.product_id', 'bom_items.uom_id',
        'samples.style_id', 'samples.sample_type_id', 'samples.required_on',
        'sample_comments.commented_on', 'sample_comments.comment', 'sample_comments.result',
        'lab_dips.style_id', 'lab_dips.color_id', 'lab_dips.submit_no', 'lab_dips.submitted_on',
        'trims_approvals.style_id', 'trims_approvals.product_id', 'trims_approvals.submitted_on',
        // Sourcing, factory PO & production.
        'factory_evaluations.factory_id', 'factory_evaluations.evaluated_on', 'factory_evaluations.type', 'factory_evaluations.score', 'factory_evaluations.grade',
        'compliance_audits.factory_id', 'compliance_audits.audit_type', 'compliance_audits.audited_on', 'compliance_audits.result',
        'rfqs.style_id', 'rfqs.qty', 'rfqs.due_on',
        'rfq_quotes.factory_id', 'rfq_quotes.price', 'rfq_quotes.currency_id', 'rfq_quotes.exchange_rate', 'rfq_quotes.lead_days', 'rfq_quotes.valid_until',
        'comparative_statements.rfq_id', 'comparative_statements.selected_quote_id', 'comparative_statements.reason',
        'nominations.order_detail_id', 'nominations.factory_id', 'nominations.qty', 'nominations.factory_price', 'nominations.currency_id', 'nominations.exchange_rate',
        'factory_pos.order_id', 'factory_pos.factory_id', 'factory_pos.po_date', 'factory_pos.currency_id', 'factory_pos.exchange_rate', 'factory_pos.ship_on',
        'factory_po_lines.order_detail_id', 'factory_po_lines.qty', 'factory_po_lines.price',
        'material_bookings.order_id', 'material_bookings.supplier_id', 'material_bookings.product_id', 'material_bookings.qty', 'material_bookings.uom_id',
        'material_bookings.price', 'material_bookings.currency_id', 'material_bookings.exchange_rate', 'material_bookings.eta',
        'production_updates.order_id', 'production_updates.factory_id', 'production_updates.report_on', 'production_updates.stage', 'production_updates.qty',
    ],

    /*
    | Columns left off the form (filled by the system or by a later step).
    */
    // Not null in the table, but the form may leave them blank: the model fills them in.
    'optional_columns' => ['grn_lines.unit_cost', 'grn_lines.uom_id', 'ci_lines.unit_price', 'proforma_invoices.total', 'proforma_invoices.exchange_rate',
        'buyer_claims.agreed_amount', 'buyer_claims.factory_share', 'buyer_claims.own_share'],

    'form_exclude' => [
        // HR & admin: numbers, stages moved by buttons, the CV upload, the employee made on hiring, the rating from the score.
        'job_posts.code', 'applicants.cv_path', 'applicants.employee_id', 'performance_reviews.rating', 'performance_reviews.stage', 'performance_reviews.finalised_at',
        'travel_requests.code', 'travel_requests.stage', 'travel_requests.approved_by', 'travel_requests.approved_at', 'travel_requests.reject_reason',
        'travel_requests.actual_cost', 'travel_requests.settled_on',
        'budgets.version', 'budgets.stage', 'budgets.approved_by', 'budgets.approved_at',
        'cash_forecasts.source_type', 'cash_forecasts.source_id', 'cash_forecasts.base_amount',
        // Finance: who locked a month and when, a revaluation's balances and result, and BDT values come from the system.
        'period_locks.locked_at', 'period_locks.locked_by', 'fx_revaluations.gain_loss', 'fx_revaluations.journal_entry_id',
        'fx_revaluations.fc_balance', 'fx_revaluations.book_balance', 'fx_revaluations.revalued_balance', 'post_costings.base_amount',
        'bank_statement_lines.journal_line_id',
        // Commission income, export money & claims: numbers, currencies and rates of the order or invoice, totals,
        // BDT values, links and what is received come from the system (App\Traits\IncomeRecord).
        'commission_invoices.code', 'commission_invoices.commission_agreement_id', 'commission_invoices.currency_id', 'commission_invoices.exchange_rate',
        'commission_invoices.amount', 'commission_invoices.base_amount', 'commission_invoices.received_amount',
        'commission_receipts.code', 'commission_receipts.base_amount', 'commission_receipts.journal_entry_id',
        'bill_submissions.code', 'bill_submissions.currency_id', 'bill_submissions.exchange_rate', 'bill_submissions.base_amount', 'bill_submissions.due_on',
        'realizations.code', 'realizations.lc_document_submission_id', 'realizations.bill_submission_id', 'realizations.currency_id',
        'realizations.invoice_value', 'realizations.base_amount', 'realizations.journal_entry_id',
        'realization_distributions.ledger_account_id', 'realization_distributions.base_amount', 'realization_distributions.reference_type', 'realization_distributions.reference_id',
        'factory_payables.code', 'factory_payables.currency_id', 'factory_payables.exchange_rate', 'factory_payables.base_amount',
        'buyer_claims.code', 'buyer_claims.currency_id', 'buyer_claims.exchange_rate', 'buyer_claims.base_amount', 'buyer_claims.buyer_share',
        'credit_debit_notes.code', 'credit_debit_notes.reference_type', 'credit_debit_notes.reference_id', 'credit_debit_notes.base_amount', 'credit_debit_notes.journal_entry_id',
        'factory_recoveries.currency_id', 'factory_recoveries.exchange_rate', 'factory_recoveries.base_amount',
        // LC & banking: codes, BDT values, the margin, the amendment number and the system's own discrepancies come from the system;
        // documents at the bank take the LC's currency and rate.
        'lc_document_submissions.code', 'lc_document_submissions.currency_id', 'lc_document_submissions.exchange_rate', 'lc_document_submissions.base_amount',
        'export_loans.code', 'btb_lcs.margin_amount', 'lc_amendments.amend_no', 'discrepancies.is_auto',
        // Logistics: a booking's number and a freight bill's BDT value come from the system.
        'bookings.code', 'freight_bills.base_amount',
        // Export (design 7.9): numbers, stages, totals, weights and EXP figures and dates come from the system.
        'sales_contracts.code', 'sales_contracts.base_amount', 'proforma_invoices.code', 'proforma_invoices.base_amount',
        'shipments.code', 'shipments.stage', 'shipments.shipped_by', 'shipments.shipped_at', 'shipments.cancel_reason', 'shipment_lines.fob_value',
        'commercial_invoices.code', 'commercial_invoices.buyer_id', 'commercial_invoices.total', 'commercial_invoices.base_total',
        'commercial_invoices.stage', 'commercial_invoices.finalized_by', 'commercial_invoices.finalized_at', 'ci_lines.amount',
        'packing_lists.code', 'packing_lists.total_cartons', 'packing_lists.net_kg', 'packing_lists.gross_kg', 'packing_lists.cbm',
        'doc_checklists.attachment_id',
        'exp_forms.value', 'exp_forms.currency_id', 'exp_forms.exchange_rate', 'exp_forms.base_amount', 'exp_forms.submit_due_on', 'exp_forms.repatriation_due_on',
        // Inventory: numbers, stage and posting come from the system; a count line's system qty and difference too.
        'grns.code', 'grns.stage', 'grns.posted_by', 'grns.posted_at', 'grns.cancel_reason',
        'stock_transfers.code', 'stock_transfers.stage', 'stock_transfers.posted_by', 'stock_transfers.posted_at',
        'stocktakes.code', 'stocktakes.stage', 'stocktakes.posted_by', 'stocktakes.posted_at',
        'stocktake_lines.system_qty', 'stocktake_lines.difference',
        'invoice_matches.grn_value', 'invoice_matches.difference', 'invoice_matches.matched_by',
        'reservations.released_at', 'reservations.released_by',
        // QC: an inspection's number, sample size, counts and result come from the system (App\Traits\InspectionWorkflow).
        'inspections.code', 'inspections.sample_qty', 'inspections.critical', 'inspections.major', 'inspections.minor',
        'inspections.result', 'inspections.finished_by', 'inspections.finished_at',
        'party_bank_accounts.verified_by', 'buyer_visit_expenses.expense_id', 'cost_sheets.revision',
        // A commission share's amount, currency and BDT value come from its order (App\Traits\ComputesCommissionShare).
        'commission_shares.amount', 'commission_shares.currency_id', 'commission_shares.exchange_rate', 'commission_shares.base_amount',
        // Sourcing: a PO's model comes from its order, its totals from its lines, its stage from Issue / Close / Cancel.
        'factory_pos.business_model', 'factory_pos.total', 'factory_pos.base_total', 'factory_pos.stage', 'factory_pos.issued_by', 'factory_pos.issued_at', 'factory_pos.rfq_quote_id',
        'factory_po_lines.amount', 'comparative_statements.approved_by', 'comparative_statements.approved_at',
    ],

    /*
    | Columns worked out on save: column => [a, b] means a x b (BDT value = amount x rate).
    */
    'computed' => [
        'cash_forecasts' => ['base_amount' => ['amount', 'exchange_rate']],
        'lcs' => ['base_amount' => ['amount', 'exchange_rate']],
        'btb_lcs' => ['base_amount' => ['amount', 'exchange_rate']],
        'bank_facilities' => ['base_amount' => ['limit_amount', 'exchange_rate']],
        'export_loans' => ['base_amount' => ['amount', 'exchange_rate']],
        'freight_bills' => ['base_amount' => ['amount', 'exchange_rate']],
        'opportunities' => ['base_amount' => ['expected_value', 'exchange_rate']],
        'buyer_visit_expenses' => ['base_amount' => ['amount', 'exchange_rate']],
        'cost_sheet_items' => ['amount' => ['consumption', 'unit_price']],
        'cost_sheets' => ['base_amount' => ['final_price', 'qty', 'exchange_rate']],
        'rfq_quotes' => ['base_amount' => ['price', 'exchange_rate']],
        'nominations' => ['base_amount' => ['qty', 'factory_price', 'exchange_rate']],
        'material_bookings' => ['base_amount' => ['qty', 'price', 'exchange_rate']],
    ],

    /*
    | How a row of a related table is named in dropdowns, where the default (code, name ...) is not right.
    */
    'label_columns' => [
        'job_posts' => ['code', 'title'],
        'applicants' => ['name'],
        'travel_requests' => ['code'],
        'vehicles' => ['reg_no'],
        'assets' => ['code', 'title'],
        'expenses' => ['invoice_no'],
        'budgets' => ['name'],
        'commission_invoices' => ['code'],
        'commission_receipts' => ['code'],
        'realizations' => ['code'],
        'buyer_claims' => ['code'],
        'bill_submissions' => ['code'],
        'bookings' => ['code'],
        'shipments' => ['code'],
        'commercial_invoices' => ['code'],
        'packing_lists' => ['code'],
        'sales_contracts' => ['code'],
        'proforma_invoices' => ['code'],
        'lcs' => ['lc_no'],
        'hs_codes' => ['code', 'description'],
        'grns' => ['code'],
        'stock_transfers' => ['code'],
        'stocktakes' => ['code'],
        'material_bookings' => ['code'],
        'warehouses' => ['code', 'name'],
        'inspections' => ['code'],
        'aql_plans' => ['name'],
        'users' => ['code', 'company_name'],
        'products' => ['code', 'name'],
        'product_categories' => ['name'],
        'employees' => ['emp_id', 'name'],
        'styles' => ['style_no'],
        'boms' => ['version'],
        'samples' => ['code'],
        'size_sets' => ['name'],
        'cost_heads' => ['code', 'name'],
        'inquiries' => ['code'],
        'cost_sheets' => ['code'],
        'commission_agreements' => ['code'],
        'ta_templates' => ['name'],
        'delay_reasons' => ['code', 'name'],
        'rfqs' => ['code'],
        'factory_pos' => ['code'],
    ],

    /*
    | A dropdown label built with SQL from more than one table: table => expression.
    */
    'label_sql' => [
        'budgets' => "concat(name, ' v', version)",
        // Finance: a ledger by its code and name; a reconciliation by its account and statement date.
        'ledger_accounts' => "concat(code, ' ', name)",
        'bank_reconciliations' => "concat(ifnull((select title from accounts where accounts.id = bank_reconciliations.account_id), ''), ' - ', date_format(statement_date, '%d %b %Y'))",
        'journal_lines' => "concat((select entry_no from journal_entries where journal_entries.id = journal_lines.journal_entry_id), ' ', if(debit > 0, concat('Dr ', debit), concat('Cr ', credit)))",
        // Commission income, export money & claims: each record by its number and party or invoice.
        'commission_invoices' => "concat(code, ifnull(concat(' - ', (select code from users where users.id = commission_invoices.payer_id)), ''))",
        'commission_receipts' => "concat(code, ifnull(concat(' - ', (select code from users where users.id = commission_receipts.payer_id)), ''))",
        'bill_submissions' => "concat(code, ifnull(concat(' - ', (select code from commercial_invoices where commercial_invoices.id = bill_submissions.commercial_invoice_id)), ''))",
        'realizations' => "concat(code, ifnull(concat(' - ', (select code from commercial_invoices where commercial_invoices.id = realizations.commercial_invoice_id)), ''))",
        'factory_payables' => "concat(ifnull(code, ''), ifnull(concat(' - ', (select code from users where users.id = factory_payables.factory_id)), ''))",
        'buyer_claims' => "concat(code, ifnull(concat(' - ', (select code from users where users.id = buyer_claims.buyer_id)), ''))",
        'btb_acceptances' => "concat(bill_no, ifnull(concat(' - ', (select btb_no from btb_lcs where btb_lcs.id = btb_acceptances.btb_lc_id)), ''))",
        // LC & banking: an LC by its number and buyer; a bank limit by bank and kind.
        'lcs' => "concat(lc_no, ifnull(concat(' - ', (select code from users where users.id = lcs.buyer_id)), ''), if(is_own = 1, '', ' (factory)'))",
        'btb_lcs' => "btb_no",
        'lc_document_submissions' => "concat(code, ifnull(concat(' - ', (select lc_no from lcs where lcs.id = lc_document_submissions.lc_id)), ''))",
        'bank_facilities' => "concat(ifnull(bank_name, ''), ' - ', upper(ifnull(facility_type, '')))",
        'export_loans' => "code",
        'accounts' => "concat(ifnull(bank_name, title), ifnull(concat(' - ', account_number), ''))",
        // Export: a shipment by its number, buyer and B/L; its papers by their number and shipment.
        'shipments' => "concat(code, ifnull(concat(' - ', (select code from users where users.id = shipments.buyer_id)), ''), ifnull(concat(' (', bl_no, ')'), ''))",
        'commercial_invoices' => "concat(code, ifnull(concat(' - ', (select code from shipments where shipments.id = commercial_invoices.shipment_id)), ''))",
        'packing_lists' => "concat(code, ifnull(concat(' - ', (select code from shipments where shipments.id = packing_lists.shipment_id)), ''))",
        'sales_contracts' => "concat(code, ifnull(concat(' - ', (select code from users where users.id = sales_contracts.buyer_id)), ''))",
        // Inventory: a bin by its warehouse, a lot by its product, a purchase by its number and supplier.
        'bins' => "concat(ifnull((select ifnull(code, name) from warehouses where warehouses.id = bins.warehouse_id), ''), ' / ', code, ifnull(concat(' - ', name), ''))",
        'lots' => "concat(ifnull((select ifnull(code, name) from products where products.id = lots.product_id), ''), ' / ', code)",
        'purchses' => "concat(ifnull(pid, concat('Purchase #', id)), ifnull(concat(' - ', (select code from users where users.id = purchses.supplier_id)), ''))",
        'purchase_details' => "concat((select ifnull(pid, concat('Purchase #', purchses.id)) from purchses where purchses.id = purchase_details.purchase_id), ' - ', ifnull((select name from products where products.id = purchase_details.product_id), ''), ' (', trim(trailing '.' from trim(trailing '0' from qty)), ')')",
        // A delivery reads by its order, its number and its qty.
        'order_deliveries' => "concat((select ifnull(oid, concat('Order #', orders.id)) from orders where orders.id = order_deliveries.order_id), ' - Delivery ', delivery_no, ' (', trim(trailing '.' from trim(trailing '0' from qty)), ' pcs)')",
        'inspections' => "concat(code, ' - ', ifnull((select ifnull(oid, concat('Order #', orders.id)) from orders where orders.id = inspections.order_id), ''))",
        // An order reads by its number and buyer; an order line by its order and style (or product).
        'orders' => "concat(ifnull(oid, concat('Order #', id)), ifnull(concat(' - ', (select code from users where users.id = orders.customer_id)), ''))",
        'order_details' => "concat((select ifnull(oid, concat('Order #', orders.id)) from orders where orders.id = order_details.order_id), ' - ', ifnull((select style_no from styles where styles.id = order_details.style_id), (select name from products where products.id = order_details.product_id)))",
        'styles' => "concat(style_no, ifnull(concat(' - ', (select code from users where users.id = styles.buyer_id)), ''))",
        'boms' => "concat((select style_no from styles where styles.id = boms.style_id), ' - BOM v', ifnull(version, ''))",
        'samples' => "concat(code, ifnull(concat(' - ', (select style_no from styles where styles.id = samples.style_id)), ''))",
        'rfqs' => "concat(code, ifnull(concat(' - ', (select style_no from styles where styles.id = rfqs.style_id)), ''))",
        'rfq_quotes' => "concat((select code from rfqs where rfqs.id = rfq_quotes.rfq_id), ' - ', ifnull((select code from users where users.id = rfq_quotes.factory_id), ''), ' @ ', trim(trailing '.' from trim(trailing '0' from price)), ' ', ifnull((select code from currencies where currencies.id = rfq_quotes.currency_id), ''))",
        'factory_pos' => "concat(code, ifnull(concat(' - ', (select code from users where users.id = factory_pos.factory_id)), ''))",
    ],

    /*
    | Picture columns: table => [column => folder under public/].
    */
    'images' => ['styles' => ['image' => 'assets/images/style']],

    /*
    | The "active" value of a status column that is not 'Active' (users keep 1 / 0).
    */
    'active_values' => ['users' => 1],

    /*
    | Which rows a column may point at: table => column => [column => allowed values].
    | "any" applies to every table. Parties live in users, told apart by type.
    */
    'fk_filters' => [
        // HR & admin: repairs come from service providers, suppliers or transport companies; assets still in use.
        'asset_maintenances' => ['vendor_id' => ['type' => ['service', 'supplier', 'transport']]],
        // Budget: an open year only.
        'budgets' => ['financial_year_id' => ['status' => ['Open']]],
        // Finance: only ledgers that take postings; a revaluation only on an asset or liability.
        'posting_rules' => ['debit_ledger_id' => ['is_group' => [0]], 'credit_ledger_id' => ['is_group' => [0]]],
        'fx_revaluations' => ['ledger_account_id' => ['is_group' => [0], 'type' => ['Asset', 'Liability']]],
        'tax_rates' => ['ledger_account_id' => ['is_group' => [0]]],
        // Commission is paid by a buyer or a factory; notes go to them too.
        'commission_invoices' => ['payer_id' => ['type' => ['buyer', 'customer', 'factory']]],
        'commission_receipts' => ['payer_id' => ['type' => ['buyer', 'customer', 'factory']]],
        'credit_debit_notes' => ['party_id' => ['type' => ['buyer', 'customer', 'factory']]],
        // LC & banking: the beneficiary of a factory's LC is a factory.
        'lcs' => ['beneficiary_id' => ['type' => ['factory']]],
        // Logistics: freight bills come from forwarders, C&F agents and transporters, under a freight cost head.
        'freight_bills' => ['vendor_id' => ['type' => ['forwarder', 'cnf', 'transport']], 'cost_head_id' => ['group' => ['freight', 'other']]],
        'inspections' => ['third_party_id' => ['type' => ['inspection', 'lab']]],
        'any' => [
            'buyer_id' => ['type' => ['buyer', 'customer']],
            'factory_id' => ['type' => ['factory']],
            'supplier_id' => ['type' => ['supplier', 'factory']],
            'vendor_id' => ['type' => ['supplier', 'hotel', 'transport', 'forwarder', 'cnf', 'agent']],
            'forwarder_id' => ['type' => ['forwarder']],
            'cnf_agent_id' => ['type' => ['cnf']],
            'lab_id' => ['type' => ['lab']],
        ],
        // Only materials go into a BOM; a style is a finished garment.
        'bom_items' => ['product_id' => ['item_type' => ['fabric', 'trim', 'accessory', 'packing']]],
        'trims_approvals' => ['product_id' => ['item_type' => ['trim', 'accessory', 'packing']]],
        'styles' => ['product_id' => ['item_type' => ['finished']]],
        'material_bookings' => ['product_id' => ['item_type' => ['fabric', 'trim', 'accessory', 'packing']]],
    ],

    /*
    | A dropdown row must belong to another field on the same form: table => [column => [their column => form field]].
    */
    'fk_match' => [
        // A claim's order is the claiming buyer's.
        'buyer_claims' => ['order_id' => ['customer_id' => 'buyer_id']],
        // Export: a PI's order is the buyer's; an EXP's or packing list's invoice is of the same shipment.
        'proforma_invoices' => ['order_id' => ['customer_id' => 'buyer_id']],
        'exp_forms' => ['commercial_invoice_id' => ['shipment_id' => 'shipment_id']],
        'packing_lists' => ['commercial_invoice_id' => ['shipment_id' => 'shipment_id']],
        // Inventory: a GRN's purchase or booking is from its supplier; a lot is a lot of the chosen product;
        // a bill is matched to a GRN of the same purchase.
        'grns' => ['purchase_id' => ['supplier_id' => 'supplier_id'], 'material_booking_id' => ['supplier_id' => 'supplier_id']],
        'grn_lines' => ['lot_id' => ['product_id' => 'product_id']],
        'stock_transfer_lines' => ['lot_id' => ['product_id' => 'product_id']],
        'stocktake_lines' => ['lot_id' => ['product_id' => 'product_id']],
        'invoice_matches' => ['grn_id' => ['purchase_id' => 'purchase_id']],
        // An inspection's delivery must be a delivery of the same order.
        'inspections' => ['order_delivery_id' => ['order_id' => 'order_id']],
        'styles' => ['buyer_brand_id' => ['buyer_id' => 'buyer_id']],
        // A cost sheet's style must be one of the chosen buyer's styles.
        'cost_sheets' => ['style_id' => ['buyer_id' => 'buyer_id']],
        // A delivery line must be a line of the same order.
        'order_deliveries' => ['order_detail_id' => ['order_id' => 'order_id']],
        // The chosen quote must be one of this RFQ's quotes.
        'comparative_statements' => ['selected_quote_id' => ['rfq_id' => 'rfq_id']],
    ],

    /*
    | The columns a list (and a child table on a show page) shows, in order, for tables too wide to show whole.
    */
    'list_columns' => [
        'job_posts' => ['code', 'title', 'department_id', 'designation_id', 'vacancies', 'closes_on', 'stage'],
        'applicants' => ['name', 'job_post_id', 'phone', 'applied_on', 'source', 'stage', 'interview_at'],
        'performance_reviews' => ['employee_id', 'period', 'reviewer_id', 'score', 'rating', 'stage'],
        'asset_custodies' => ['asset_id', 'employee_id', 'qty', 'given_on', 'location', 'returned_on'],
        'asset_maintenances' => ['asset_id', 'type', 'serviced_on', 'vendor_id', 'cost', 'next_due_on'],
        'travel_requests' => ['code', 'employee_id', 'destination', 'from_on', 'to_on', 'travel_mode', 'advance', 'stage'],
        'vehicles' => ['reg_no', 'model', 'driver_id', 'fitness_expires_on', 'tax_token_expires_on', 'insurance_expires_on'],
        'holidays' => ['holiday_on', 'name', 'type'],
        'budgets' => ['name', 'financial_year_id', 'branch_id', 'cost_center_id', 'version', 'stage', 'approved_at'],
        'cash_forecasts' => ['forecast_on', 'direction', 'description', 'currency_id', 'amount', 'probability', 'account_id', 'settled_on'],
        'posting_rules' => ['event', 'business_model', 'money_path', 'debit_ledger_id', 'credit_ledger_id', 'is_active'],
        'period_locks' => ['financial_year_id', 'month', 'locked_at', 'locked_by', 'remarks'],
        'fx_revaluations' => ['revalued_on', 'currency_id', 'ledger_account_id', 'rate', 'fc_balance', 'book_balance', 'revalued_balance', 'gain_loss'],
        'tax_rates' => ['tax_type', 'name', 'rate', 'effective_from', 'effective_to', 'ledger_account_id'],
        'post_costings' => ['order_id', 'cost_head_id', 'currency_id', 'planned', 'actual', 'base_amount'],
        'bank_statement_lines' => ['bank_reconciliation_id', 'line_on', 'description', 'debit', 'credit', 'journal_line_id'],
        'commission_invoices' => ['code', 'payer_id', 'order_id', 'shipment_id', 'invoice_on', 'currency_id', 'amount', 'received_amount', 'due_on'],
        'commission_receipts' => ['code', 'payer_id', 'received_on', 'currency_id', 'amount', 'bank_charges', 'account_id', 'bank_ref'],
        'commission_receipt_allocations' => ['commission_receipt_id', 'commission_invoice_id', 'amount'],
        'bill_submissions' => ['code', 'commercial_invoice_id', 'payment_mode', 'submitted_on', 'amount', 'currency_id', 'due_on', 'bank_ref'],
        'realizations' => ['code', 'commercial_invoice_id', 'value_on', 'currency_id', 'realized_amount', 'short_amount', 'bank_charges', 'exchange_rate', 'prc_no'],
        'realization_distributions' => ['realization_id', 'head', 'reference_id', 'amount', 'base_amount', 'account_id', 'remarks'],
        'factory_payables' => ['code', 'factory_id', 'order_id', 'currency_id', 'amount', 'paid_amount', 'due_on', 'paid_on'],
        'buyer_claims' => ['code', 'buyer_id', 'order_id', 'claim_type', 'claimed_on', 'claimed_amount', 'agreed_amount', 'stage'],
        'claim_lines' => ['buyer_claim_id', 'order_detail_id', 'defect_code_id', 'qty', 'amount', 'remarks'],
        'credit_debit_notes' => ['code', 'note_type', 'party_id', 'issued_on', 'amount', 'reference_id'],
        'factory_recoveries' => ['buyer_claim_id', 'factory_id', 'method', 'recovered_on', 'amount'],
        'lcs' => ['lc_no', 'kind', 'is_own', 'buyer_id', 'beneficiary_id', 'lc_type', 'currency_id', 'amount', 'issued_on', 'last_ship_on', 'expires_on'],
        'lc_orders' => ['lc_id', 'order_id', 'value'],
        'lc_amendments' => ['lc_id', 'amend_no', 'amended_on', 'new_amount', 'new_last_ship_on', 'new_expires_on', 'accepted_on'],
        'btb_lcs' => ['btb_no', 'master_lc_id', 'sales_contract_id', 'supplier_id', 'currency_id', 'amount', 'issued_on', 'expires_on', 'usance_days'],
        'btb_acceptances' => ['btb_lc_id', 'bill_no', 'docs_received_on', 'accepted_on', 'amount', 'maturity_on', 'paid_on'],
        'lc_document_submissions' => ['code', 'lc_id', 'commercial_invoice_id', 'submitted_on', 'bill_no', 'amount', 'accepted_on', 'maturity_on'],
        'discrepancies' => ['lc_document_submission_id', 'kind', 'is_auto', 'description', 'fee', 'resolved_on'],
        'bank_facilities' => ['bank_name', 'facility_type', 'currency_id', 'limit_amount', 'base_amount', 'valid_until'],
        'export_loans' => ['code', 'bank_facility_id', 'lc_id', 'sales_contract_id', 'disbursed_on', 'amount', 'currency_id', 'due_on', 'adjusted_amount'],
        'bookings' => ['code', 'shipment_id', 'forwarder_id', 'booking_no', 'booked_on', 'cut_off', 'container_type', 'container_qty', 'etd'],
        'containers' => ['container_no', 'shipment_id', 'seal_no', 'size', 'cbm'],
        'shipment_events' => ['shipment_id', 'event', 'happened_at', 'location', 'note'],
        'freight_bills' => ['bill_no', 'shipment_id', 'vendor_id', 'cost_head_id', 'bill_on', 'currency_id', 'amount', 'paid_amount', 'base_amount'],
        'shipments' => ['code', 'buyer_id', 'factory_id', 'ship_mode', 'discharge_port_id', 'ex_factory_on', 'etd', 'bl_no', 'stage'],
        'shipment_lines' => ['order_detail_id', 'order_delivery_id', 'qty', 'cartons', 'fob_value'],
        'commercial_invoices' => ['code', 'shipment_id', 'buyer_id', 'ci_date', 'currency_id', 'total', 'stage'],
        'ci_lines' => ['order_detail_id', 'description', 'hs_code_id', 'qty', 'unit_price', 'amount'],
        'packing_lists' => ['code', 'shipment_id', 'commercial_invoice_id', 'total_cartons', 'net_kg', 'gross_kg', 'cbm'],
        'cartons' => ['carton_from', 'carton_to', 'order_detail_id', 'color_id', 'size_ratio', 'pcs_per_carton', 'net_kg', 'gross_kg', 'dims'],
        'exp_forms' => ['exp_no', 'shipment_id', 'commercial_invoice_id', 'issued_on', 'value', 'currency_id', 'submit_due_on', 'submitted_on', 'repatriation_due_on'],
        'export_declarations' => ['number', 'shipment_id', 'declared_on', 'customs_station', 'cnf_agent_id', 'assessed_value'],
        'proforma_invoices' => ['code', 'buyer_id', 'order_id', 'pi_date', 'valid_until', 'currency_id', 'total'],
        'sales_contracts' => ['code', 'buyer_id', 'contract_on', 'expires_on', 'currency_id', 'value', 'tolerance_pct'],
        'sales_contract_orders' => ['order_id', 'value'],
        'doc_checklists' => ['doc_type', 'required', 'ready_on', 'remarks'],
        'permits' => ['permit_type', 'number', 'related_type', 'related_id', 'issued_on', 'expires_on'],
        'coo_records' => ['shipment_id', 'type', 'number', 'issued_on', 'issued_by'],
        'shipping_instructions' => ['shipment_id', 'sent_on', 'consignee'],
        'grns' => ['code', 'received_on', 'warehouse_id', 'supplier_id', 'purchase_id', 'challan_no', 'stage'],
        'grn_lines' => ['product_id', 'color_id', 'lot_id', 'bin_id', 'qty', 'uom_id', 'unit_cost'],
        'invoice_matches' => ['grn_id', 'bill_no', 'bill_on', 'bill_amount', 'grn_value', 'difference'],
        'stock_transfers' => ['code', 'transfer_on', 'from_warehouse_id', 'to_warehouse_id', 'stage'],
        'stock_transfer_lines' => ['product_id', 'lot_id', 'bin_id', 'to_bin_id', 'qty'],
        'stocktakes' => ['code', 'counted_on', 'warehouse_id', 'stage'],
        'stocktake_lines' => ['product_id', 'lot_id', 'bin_id', 'system_qty', 'counted_qty', 'difference'],
        'reservations' => ['product_id', 'warehouse_id', 'order_id', 'qty', 'released_at'],
        'lots' => ['product_id', 'code', 'received_on', 'expires_on'],
        'inspections' => ['code', 'inspected_on', 'order_id', 'type', 'factory_id', 'lot_qty', 'result'],
        'inspection_defects' => ['defect_code_id', 'severity', 'qty', 'remark'],
        'capas' => ['inspection_id', 'action', 'owner_id', 'due_on', 'closed_on'],
        'lab_tests' => ['style_id', 'order_id', 'lab_id', 'test_type', 'sent_on', 'result_on', 'result', 'report_no'],
        'aql_plans' => ['name', 'inspection_level', 'aql_critical', 'aql_major', 'aql_minor'],
        'styles' => ['image', 'style_no', 'buyer_id', 'buyer_brand_id', 'season_id', 'product_id'],
        'samples' => ['code', 'style_id', 'sample_type_id', 'factory_id', 'qty', 'required_on', 'sent_on', 'result'],
        'bom_items' => ['product_id', 'color_id', 'placement', 'consumption', 'uom_id', 'wastage_pct', 'supplier_id'],
        'lab_dips' => ['style_id', 'color_id', 'submit_no', 'submitted_on', 'result', 'result_on', 'factory_id'],
        // Buyer is left off: each style belongs to one buyer, and the sheet page shows it.
        'cost_sheets' => ['code', 'style_id', 'business_model', 'qty', 'final_price', 'commission_basis', 'commission_rate'],
        'commission_agreements' => ['code', 'buyer_id', 'factory_id', 'money_path', 'payer', 'basis', 'rate', 'currency_id', 'valid_from', 'valid_to'],
        'inquiries' => ['code', 'buyer_id', 'season_id', 'received_on', 'due_on', 'merchandiser_id'],
        'order_deliveries' => ['delivery_no', 'order_detail_id', 'ex_factory_on', 'etd', 'qty', 'ship_mode', 'destination_port_id'],
        'ta_tasks' => ['order_id', 'name', 'planned_on', 'actual_on', 'responsible_id', 'delay_reason_id'],
        'commission_shares' => ['party_type', 'party_id', 'basis', 'rate', 'amount', 'currency_id', 'base_amount'],
        'rfqs' => ['code', 'style_id', 'order_id', 'qty', 'due_on'],
        'rfq_quotes' => ['factory_id', 'price', 'currency_id', 'base_amount', 'lead_days', 'valid_until'],
        'comparative_statements' => ['rfq_id', 'selected_quote_id', 'approved_at'],
        'nominations' => ['order_detail_id', 'factory_id', 'qty', 'factory_price', 'currency_id', 'base_amount'],
        'factory_pos' => ['code', 'order_id', 'factory_id', 'business_model', 'po_date', 'ship_on', 'total', 'currency_id', 'stage'],
        'factory_po_lines' => ['order_detail_id', 'qty', 'price', 'amount'],
        'material_bookings' => ['code', 'order_id', 'supplier_id', 'product_id', 'qty', 'uom_id', 'price', 'currency_id', 'eta'],
        'production_updates' => ['report_on', 'order_id', 'factory_id', 'stage', 'color_id', 'qty', 'defect_qty'],
        'factory_evaluations' => ['factory_id', 'evaluated_on', 'type', 'score', 'grade', 'capacity_pcs_month', 'lines', 'valid_until'],
        'compliance_audits' => ['factory_id', 'audit_type', 'auditor', 'audited_on', 'result', 'valid_until'],
    ],

    /*
    | Unique checks with no database index: table => [[columns, the one the user types last at the end]].
    */
    // Tables whose model (App\\Traits\\FinanceRecord or HrRecord) clears a deleted row with the same key before saving, so a
    // deleted rule, month lock or cost head can be made again: their unique index is checked against live rows.
    'unique_clears_deleted' => ['posting_rules', 'period_locks', 'post_costings', 'holidays', 'vehicles'],

    'unique_rules' => [
        'posting_rules' => [['event', 'business_model', 'money_path']],
        'period_locks' => [['financial_year_id', 'month']],
        'post_costings' => [['order_id', 'cost_head_id']],
        'commission_receipt_allocations' => [['commission_receipt_id', 'commission_invoice_id']],
        'bill_submissions' => [['commercial_invoice_id']],
        'realizations' => [['prc_no']],
        'lc_orders' => [['lc_id', 'order_id']],
        'btb_acceptances' => [['btb_lc_id', 'bill_no']],
        'lc_document_submissions' => [['bill_no']],
        'bookings' => [['forwarder_id', 'booking_no']],
        'freight_bills' => [['vendor_id', 'bill_no']],
        'shipment_lines' => [['shipment_id', 'order_detail_id']],
        'ci_lines' => [['commercial_invoice_id', 'order_detail_id']],
        'coo_records' => [['shipment_id', 'type']],
        'export_declarations' => [['customs_station', 'number']],
        'exp_forms' => [['commercial_invoice_id']],
        'permits' => [['permit_type', 'number']],
        'invoice_matches' => [['grn_id'], ['purchase_id', 'bill_no']],
        'stocktake_lines' => [['stocktake_id', 'lot_id', 'bin_id', 'product_id']],
        'stock_transfer_lines' => [['stock_transfer_id', 'lot_id', 'bin_id', 'to_bin_id', 'product_id']],
        'inspection_defects' => [['inspection_id', 'defect_code_id']],
        'boms' => [['style_id', 'version']],
        'lab_dips' => [['style_id', 'color_id', 'submit_no']],
        'trims_approvals' => [['style_id', 'product_id', 'submitted_on']],
        'order_deliveries' => [['order_id', 'delivery_no']],
        'ta_template_tasks' => [['ta_template_id', 'name']],
        'comparative_statements' => [['rfq_id']],
        'factory_po_lines' => [['factory_po_id', 'order_detail_id']],
        'nominations' => [['order_detail_id', 'factory_id']],
    ],

    /*
    | Rules a column type cannot say: table => [column => [rule ...]]. "php:" writes the rule as code.
    */
    'extra_rules' => [
        // HR & admin (design 7.15).
        'job_posts' => [
            'designation_id' => ['php:new \\App\\Rules\\HrCheck("post_designation", $this->all(), $id)'],
            'vacancies' => ['php:new \\App\\Rules\\HrCheck("post_vacancies", $this->all(), $id)'],
            'stage' => ['php:new \\App\\Rules\\HrCheck("post_stage", $this->all(), $id)'],
            'opens_on' => ['php:new \\App\\Rules\\HrCheck("post_opens", $this->all(), $id)'],
            'salary_to' => ['gte:salary_from'],
            'title' => ['min:3'],
        ],
        'applicants' => [
            'job_post_id' => ['php:new \\App\\Rules\\HrCheck("applicant_post", $this->all(), $id)'],
            'email' => ['php:new \\App\\Rules\\HrCheck("applicant_contact", $this->all(), $id)'],
            'phone' => ['php:new \\App\\Rules\\HrCheck("applicant_contact", $this->all(), $id)'],
            'stage' => ['php:new \\App\\Rules\\HrCheck("applicant_stage", $this->all(), $id)'],
            'offered_salary' => ['php:new \\App\\Rules\\HrCheck("applicant_offer", $this->all(), $id)'],
            'joining_on' => ['php:new \\App\\Rules\\HrCheck("applicant_joining", $this->all(), $id)'],
            'applied_on' => ['before_or_equal:today'],
            'name' => ['min:2'],
        ],
        'performance_reviews' => [
            'reviewer_id' => ['php:new \\App\\Rules\\HrCheck("review_people", $this->all(), $id)'],
            'period' => ['php:new \\App\\Rules\\HrCheck("review_period", $this->all(), $id)'],
            'employee_id' => ['php:new \\App\\Rules\\HrCheck("review_lock", $this->all(), $id)'],
            'reviewed_on' => ['before_or_equal:today'],
        ],
        'asset_custodies' => [
            'asset_id' => ['php:new \\App\\Rules\\HrCheck("custody_asset", $this->all(), $id)'],
            'employee_id' => ['php:new \\App\\Rules\\HrCheck("custody_employee", $this->all(), $id)'],
            'returned_on' => ['before_or_equal:today'],
            'condition_in' => ['php:new \\App\\Rules\\HrCheck("custody_return", $this->all(), $id)'],
            'given_on' => ['before_or_equal:today'],
        ],
        'asset_maintenances' => [
            'asset_id' => ['php:new \\App\\Rules\\HrCheck("maint_asset", $this->all(), $id)'],
            'next_due_on' => ['php:new \\App\\Rules\\HrCheck("maint_next", $this->all(), $id)'],
            'expense_id' => ['php:new \\App\\Rules\\HrCheck("maint_expense", $this->all(), $id)'],
            'serviced_on' => ['before_or_equal:today'],
            'work_done' => ['min:3'],
        ],
        'travel_requests' => [
            'employee_id' => ['php:new \\App\\Rules\\HrCheck("trip_employee", $this->all(), $id)'],
            'vehicle_id' => ['php:new \\App\\Rules\\HrCheck("trip_vehicle", $this->all(), $id)'],
            'advance' => ['php:new \\App\\Rules\\HrCheck("trip_advance", $this->all(), $id)'],
            'from_on' => ['php:new \\App\\Rules\\HrCheck("trip_dates", $this->all(), $id)'],
            'purpose' => ['min:3', 'php:new \\App\\Rules\\HrCheck("trip_lock", $this->all(), $id)'],
            'destination' => ['min:2'],
        ],
        'vehicles' => [
            'driver_id' => ['php:new \\App\\Rules\\HrCheck("vehicle_driver", $this->all(), $id)'],
            'asset_id' => ['php:new \\App\\Rules\\HrCheck("vehicle_asset", $this->all(), $id)'],
            'fitness_expires_on' => ['php:new \\App\\Rules\\HrCheck("paper_date", $this->all(), $id)'],
            'tax_token_expires_on' => ['php:new \\App\\Rules\\HrCheck("paper_date", $this->all(), $id)'],
            'insurance_expires_on' => ['php:new \\App\\Rules\\HrCheck("paper_date", $this->all(), $id)'],
            'route_permit_expires_on' => ['php:new \\App\\Rules\\HrCheck("paper_date", $this->all(), $id)'],
        ],
        'holidays' => [
            'holiday_on' => ['php:new \\App\\Rules\\HrCheck("holiday_date", $this->all(), $id)'],
            'name' => ['min:3'],
        ],
        // Budget & treasury (design 7.14).
        'budgets' => [
            'financial_year_id' => ['php:new \\App\\Rules\\BudgetCheck("year", $this->all(), $id)'],
            'cost_center_id' => ['php:new \\App\\Rules\\BudgetCheck("cost_center", $this->all(), $id)'],
            'branch_id' => ['php:new \\App\\Rules\\BudgetCheck("draft", $this->all(), $id)'],
            'name' => ['min:3'],
        ],
        'cash_forecasts' => [
            'account_id' => ['php:new \\App\\Rules\\FinanceCheck("pay_account", $this->all(), $id)'],
            'exchange_rate' => ['php:new \\App\\Rules\\BaseCurrencyRate($this->input("currency_id"))'],
            'forecast_on' => ['php:new \\App\\Rules\\BudgetCheck("forecast_date", $this->all(), $id)'],
            'settled_on' => ['before_or_equal:today'],
            'description' => ['min:3'],
        ],
        // Finance & accounting (design 7.13): rules, month locks, revaluation (IAS 21), tax rates, post costing, statements.
        'posting_rules' => [
            'debit_ledger_id' => ['php:new \\App\\Rules\\FinanceCheck("rule_debit", $this->all(), $id)'],
            'credit_ledger_id' => ['php:new \\App\\Rules\\FinanceCheck("rule_credit", $this->all(), $id)'],
            'money_path' => ['php:new \\App\\Rules\\FinanceCheck("rule_path", $this->all(), $id)'],
        ],
        'period_locks' => [
            'financial_year_id' => ['php:new \\App\\Rules\\FinanceCheck("lock_year", $this->all(), $id)'],
            'month' => ['php:new \\App\\Rules\\FinanceCheck("lock_month", $this->all(), $id)'],
            'remarks' => ['min:5'],
        ],
        'fx_revaluations' => [
            'revalued_on' => ['before_or_equal:today', 'php:new \\App\\Rules\\FinanceCheck("fxr_date", $this->all(), $id)'],
            'currency_id' => ['php:new \\App\\Rules\\FinanceCheck("fxr_currency", $this->all(), $id)'],
            'ledger_account_id' => ['php:new \\App\\Rules\\FinanceCheck("fxr_ledger", $this->all(), $id)'],
        ],
        'tax_rates' => [
            'ledger_account_id' => ['php:new \\App\\Rules\\FinanceCheck("tax_ledger", $this->all(), $id)'],
            'effective_from' => ['php:new \\App\\Rules\\FinanceCheck("tax_period", $this->all(), $id)'],
        ],
        'post_costings' => [
            'order_id' => ['php:new \\App\\Rules\\FinanceCheck("pc_order", $this->all(), $id)'],
            'exchange_rate' => ['php:new \\App\\Rules\\BaseCurrencyRate($this->input("currency_id"))'],
        ],
        'bank_statement_lines' => [
            'bank_reconciliation_id' => ['php:new \\App\\Rules\\FinanceCheck("stmt_reconciliation", $this->all(), $id)'],
            'line_on' => ['php:new \\App\\Rules\\FinanceCheck("stmt_date", $this->all(), $id)'],
            'debit' => ['php:new \\App\\Rules\\FinanceCheck("stmt_amount", $this->all(), $id)'],
        ],
        // Commission income, export money & claims (design 7.12, D03 to D05).
        'commission_invoices' => [
            'order_id' => ['php:new \\App\\Rules\\IncomeCheck("ci_order", $this->all(), $id)'],
            'shipment_id' => ['php:new \\App\\Rules\\IncomeCheck("ci_shipment", $this->all(), $id)'],
            'payer_id' => ['php:new \\App\\Rules\\IncomeCheck("ci_payer", $this->all(), $id)'],
            'invoice_on' => ['before_or_equal:today', 'php:new \\App\\Rules\\IncomeCheck("ci_date", $this->all(), $id)'],
        ],
        'commission_receipts' => [
            'payer_id' => ["php:new \\App\\Rules\\FixedOnceLines('commission_receipts', \$id, 'commission_receipt_allocations', 'commission_receipt_id')"],
            'currency_id' => ["php:new \\App\\Rules\\FixedOnceLines('commission_receipts', \$id, 'commission_receipt_allocations', 'commission_receipt_id')"],
            'exchange_rate' => ['php:new \App\Rules\BaseCurrencyRate($this->input("currency_id"))'],
            'received_on' => ['before_or_equal:today'],
            'amount' => ['php:new \\App\\Rules\\IncomeCheck("rc_amount", $this->all(), $id)'],
            'bank_charges' => ['php:new \\App\\Rules\\IncomeCheck("rc_charges", $this->all(), $id)'],
        ],
        'commission_receipt_allocations' => ['amount' => ['php:new \\App\\Rules\\IncomeCheck("alloc", $this->all(), $id)']],
        'bill_submissions' => [
            'commercial_invoice_id' => ['php:new \\App\\Rules\\IncomeCheck("bs_invoice", $this->all(), $id)'],
            'account_id' => ['php:\\Illuminate\\Validation\\Rule::requiredIf(fn () => ($c = \\App\\Support\\Income::ci($this->input("commercial_invoice_id"))) && \\App\\Support\\Income::ciIsOurs($c))'],
            'tenor_days' => ['php:\\Illuminate\\Validation\\Rule::requiredIf(fn () => $this->input("payment_mode") === "da")'],
            'submitted_on' => ['before_or_equal:today', 'php:new \\App\\Rules\\IncomeCheck("bs_date", $this->all(), $id)'],
            'amount' => ['php:new \\App\\Rules\\IncomeCheck("bs_amount", $this->all(), $id)'],
        ],
        'realizations' => [
            'commercial_invoice_id' => ['php:new \\App\\Rules\\IncomeCheck("rl_invoice", $this->all(), $id)'],
            'account_id' => ['php:\\Illuminate\\Validation\\Rule::requiredIf(fn () => ($c = \\App\\Support\\Income::ci($this->input("commercial_invoice_id"))) && \\App\\Support\\Income::ciIsOurs($c))'],
            'value_on' => ['before_or_equal:today', 'php:new \\App\\Rules\\IncomeCheck("rl_date", $this->all(), $id)'],
            'exchange_rate' => ['php:new \App\Rules\BaseCurrencyRate(\App\Support\Income::ci($this->input("commercial_invoice_id"))?->currency_id)'],
            'realized_amount' => ['php:new \\App\\Rules\\IncomeCheck("rl_amount", $this->all(), $id)'],
            'short_reason' => ['php:\\Illuminate\\Validation\\Rule::requiredIf(fn () => (float) $this->input("short_amount") > 0)', 'min:5'],
            'bank_charges' => ['php:new \\App\\Rules\\IncomeCheck("rl_charges", $this->all(), $id)'],
        ],
        'realization_distributions' => [
            'head' => ['php:new \\App\\Rules\\IncomeCheck("dist_head", $this->all(), $id)'],
            'amount' => ['php:new \\App\\Rules\\IncomeCheck("dist_amount", $this->all(), $id)'],
            'account_id' => ['php:\\Illuminate\\Validation\\Rule::requiredIf(fn () => in_array($this->input("head"), ["erq", "margin", "own"], true))'],
            'commission_invoice_id' => ['php:\\Illuminate\\Validation\\Rule::requiredIf(fn () => $this->input("head") === "commission")', 'php:new \\App\\Rules\\IncomeCheck("dist_ref", $this->all(), $id)'],
            'factory_payable_id' => ['php:\\Illuminate\\Validation\\Rule::requiredIf(fn () => $this->input("head") === "factory")', 'php:new \\App\\Rules\\IncomeCheck("dist_ref", $this->all(), $id)'],
            'btb_acceptance_id' => ['php:\\Illuminate\\Validation\\Rule::requiredIf(fn () => $this->input("head") === "btb")', 'php:new \\App\\Rules\\IncomeCheck("dist_ref", $this->all(), $id)'],
            'export_loan_id' => ['php:\\Illuminate\\Validation\\Rule::requiredIf(fn () => $this->input("head") === "pc")', 'php:new \\App\\Rules\\IncomeCheck("dist_ref", $this->all(), $id)'],
        ],
        'factory_payables' => [
            'order_id' => ['php:new \\App\\Rules\\IncomeCheck("fp_order", $this->all(), $id)'],
            'factory_id' => ['php:new \\App\\Rules\\IncomeCheck("fp_factory", $this->all(), $id)'],
            'realization_id' => ['php:new \\App\\Rules\\IncomeCheck("fp_realization", $this->all(), $id)'],
            'amount' => ['php:new \\App\\Rules\\IncomeCheck("fp_amount", $this->all(), $id)'],
            'paid_amount' => ['php:new \\App\\Rules\\IncomeCheck("fp_paid", $this->all(), $id)'],
            'paid_on' => ['php:\\Illuminate\\Validation\\Rule::requiredIf(fn () => (float) $this->input("paid_amount") > 0)', 'before_or_equal:today'],
            // Paid outside export money: the bank account it left (design 7.13).
            'account_id' => ['php:\\Illuminate\\Validation\\Rule::requiredIf(fn () => (float) $this->input("paid_amount") > 0)', 'php:new \\App\\Rules\\FinanceCheck("pay_account", $this->all(), $id)'],
        ],
        'buyer_claims' => [
            'order_id' => ['php:new \\App\\Rules\\IncomeCheck("cl_order", $this->all(), $id)'],
            'shipment_id' => ['php:new \\App\\Rules\\IncomeCheck("cl_shipment", $this->all(), $id)'],
            'claimed_on' => ['before_or_equal:today', 'php:new \\App\\Rules\\IncomeCheck("cl_date", $this->all(), $id)'],
            'claimed_amount' => ['php:new \\App\\Rules\\IncomeCheck("cl_claimed", $this->all(), $id)'],
            'agreed_amount' => ['php:\\Illuminate\\Validation\\Rule::requiredIf(fn () => in_array($this->input("stage"), ["agreed", "settled"], true))', 'php:new \\App\\Rules\\IncomeCheck("cl_agreed", $this->all(), $id)'],
            'factory_share' => ['php:\\Illuminate\\Validation\\Rule::requiredIf(fn () => in_array($this->input("stage"), ["agreed", "settled"], true))', 'php:new \\App\\Rules\\IncomeCheck("cl_shares", $this->all(), $id)'],
            'own_share' => ['php:\\Illuminate\\Validation\\Rule::requiredIf(fn () => in_array($this->input("stage"), ["agreed", "settled"], true))'],
            'stage' => ['php:new \\App\\Rules\\IncomeCheck("cl_stage", $this->all(), $id)'],
            'settle_method' => ['php:\\Illuminate\\Validation\\Rule::requiredIf(fn () => in_array($this->input("stage"), ["agreed", "settled"], true))'],
            'settled_on' => ['php:\\Illuminate\\Validation\\Rule::requiredIf(fn () => $this->input("stage") === "settled")', 'before_or_equal:today'],
            'description' => ['min:10'],
        ],
        'claim_lines' => ['order_detail_id' => ['php:new \\App\\Rules\\IncomeCheck("cl_line", $this->all(), $id)'], 'amount' => ['php:new \\App\\Rules\\IncomeCheck("cl_line_amount", $this->all(), $id)']],
        'factory_recoveries' => [
            'factory_id' => ['php:new \\App\\Rules\\IncomeCheck("rec_factory", $this->all(), $id)'],
            'amount' => ['php:new \\App\\Rules\\IncomeCheck("rec_amount", $this->all(), $id)'],
            'recovered_on' => ['before_or_equal:today', 'php:new \\App\\Rules\\IncomeCheck("rec_date", $this->all(), $id)'],
            'account_id' => ['php:\\Illuminate\\Validation\\Rule::requiredIf(fn () => $this->input("method") === "cash")', 'php:new \\App\\Rules\\FinanceCheck("pay_account", $this->all(), $id)'],
        ],
        'credit_debit_notes' => [
            'party_id' => ['php:new \\App\\Rules\\IncomeCheck("note_party", $this->all(), $id)'],
            'buyer_claim_id' => ['php:new \\App\\Rules\\IncomeCheck("note_ref", $this->all(), $id)'],
            'commission_invoice_id' => ['php:new \\App\\Rules\\IncomeCheck("note_ref", $this->all(), $id)'],
            'factory_payable_id' => ['php:new \\App\\Rules\\IncomeCheck("note_ref", $this->all(), $id)'],
            'currency_id' => ['php:\\Illuminate\\Validation\\Rule::requiredIf(fn () => ! $this->filled("buyer_claim_id") && ! $this->filled("commission_invoice_id") && ! $this->filled("factory_payable_id"))'],
            'exchange_rate' => ['php:new \App\Rules\BaseCurrencyRate($this->input("currency_id"))'],
            'issued_on' => ['before_or_equal:today'],
            'reason' => ['min:10'],
        ],
        // LC & banking (design 7.11): UCP 600, Bangladesh Bank foreign exchange rules and D08.
        'lcs' => [
            'kind' => ['php:new \App\Rules\LcCheck("lc_kind", $this->all(), $id)'],
            'is_own' => ['php:new \App\Rules\LcCheck("lc_own", $this->all(), $id)'],
            'buyer_id' => ["php:new \\App\\Rules\\FixedOnceLines('lcs', \$id, 'lc_orders', 'lc_id')"],
            'beneficiary_id' => ['php:\Illuminate\Validation\Rule::requiredIf(fn () => ! $this->boolean("is_own"))'],
            'account_id' => ['php:\Illuminate\Validation\Rule::requiredIf(fn () => $this->boolean("is_own"))'],
            'currency_id' => ["php:new \\App\\Rules\\FixedOnceLines('lcs', \$id, 'lc_orders', 'lc_id')"],
            'exchange_rate' => ['php:new \App\Rules\BaseCurrencyRate($this->input("currency_id"))'],
            'amount' => ['php:new \App\Rules\LcCheck("lc_amount", $this->all(), $id)'],
            'commission_amount' => ['php:new \App\Rules\LcCheck("lc_costs", $this->all(), $id)'],
            'issued_on' => ['before_or_equal:today'],
            'usance_days' => [
                'php:\Illuminate\Validation\Rule::requiredIf(fn () => \App\Support\Lc::isUsance($this->input("lc_type")))',
                'php:new \App\Rules\LcCheck("lc_usance", $this->all(), $id)',
            ],
        ],
        'lc_orders' => [
            'order_id' => ['php:new \App\Rules\LcOrder($this->input("lc_id"), null, $id)'],
            'value' => ['php:new \App\Rules\LcOrder($this->input("lc_id"), $this->input("order_id"), $id)'],
        ],
        'lc_amendments' => [
            'amended_on' => ['before_or_equal:today', 'php:new \App\Rules\LcCheck("amend_date", $this->all(), $id)'],
            'new_amount' => ['php:new \App\Rules\LcCheck("amend_amount", $this->all(), $id)'],
            'new_last_ship_on' => ['php:new \App\Rules\LcCheck("amend_ship", $this->all(), $id)'],
            'new_expires_on' => ['php:new \App\Rules\LcCheck("amend_expiry", $this->all(), $id)'],
            'changes' => ['min:10'],
            'accepted_on' => ['before_or_equal:today'],
        ],
        'btb_lcs' => [
            'master_lc_id' => ['required_without:sales_contract_id', 'prohibits:sales_contract_id', 'php:new \App\Rules\LcCheck("btb_base", $this->all(), $id)'],
            'sales_contract_id' => ['php:new \App\Rules\LcCheck("btb_base", $this->all(), $id)'],
            'account_id' => ['php:\Illuminate\Validation\Rule::requiredIf(fn () => \App\Support\Lc::ownBase($this->input("master_lc_id"), $this->input("sales_contract_id")))'],
            'exchange_rate' => ['php:new \App\Rules\BaseCurrencyRate($this->input("currency_id"))'],
            'amount' => [
                'php:new \App\Rules\BtbEntitlement($this->input("master_lc_id"), $this->input("sales_contract_id"), $this->input("exchange_rate"), $id)',
                'php:new \App\Rules\LcCheck("btb_amount", $this->all(), $id)',
            ],
            'issued_on' => ['before_or_equal:today', 'php:new \App\Rules\LcCheck("btb_issued", $this->all(), $id)'],
            'usance_days' => ['php:new \App\Rules\LcCheck("btb_usance", $this->all(), $id)'],
        ],
        'btb_acceptances' => [
            'docs_received_on' => ['before_or_equal:today', 'php:new \App\Rules\LcCheck("acc_docs", $this->all(), $id)'],
            'accepted_on' => ['before_or_equal:today'],
            'amount' => ['php:new \App\Rules\LcCheck("acc_amount", $this->all(), $id)'],
            'maturity_on' => ['php:new \App\Rules\LcCheck("needs_accepted", $this->all(), $id)'],
            'paid_on' => ['before_or_equal:today', 'php:new \App\Rules\LcCheck("needs_accepted", $this->all(), $id)'],
        ],
        'lc_document_submissions' => [
            'commercial_invoice_id' => ['php:new \App\Rules\LcSubmissionInvoice($this->input("lc_id"), $id)'],
            'account_id' => ['php:\Illuminate\Validation\Rule::requiredIf(fn () => \App\Support\Lc::ownBase($this->input("lc_id"), null))'],
            'submitted_on' => ['before_or_equal:today', 'php:new \App\Rules\LcCheck("sub_date", $this->all(), $id)'],
            'amount' => ['php:new \App\Rules\LcCheck("sub_amount", $this->all(), $id)'],
            'accepted_on' => ['before_or_equal:today'],
            'maturity_on' => ['php:new \App\Rules\LcCheck("needs_accepted", $this->all(), $id)'],
        ],
        'discrepancies' => [
            'kind' => ['php:new \App\Rules\LcCheck("disc_kind", $this->all(), $id)'],
            'description' => ['min:5'],
            'resolved_on' => ['before_or_equal:today', 'php:new \App\Rules\LcCheck("resolved", $this->all(), $id)'],
        ],
        'bank_facilities' => [
            'exchange_rate' => ['php:new \App\Rules\BaseCurrencyRate($this->input("currency_id"))'],
            'limit_amount' => ['php:new \App\Rules\LcCheck("fac_limit", $this->all(), $id)'],
            'valid_until' => ['php:new \App\Rules\LcCheck("fac_valid", $this->all(), $id)'],
        ],
        'export_loans' => [
            'bank_facility_id' => ['php:new \App\Rules\LcCheck("loan_facility", $this->all(), $id)'],
            'lc_id' => ['required_without:sales_contract_id', 'prohibits:sales_contract_id', 'php:new \App\Rules\LcCheck("loan_base", $this->all(), $id)'],
            'exchange_rate' => ['php:new \App\Rules\BaseCurrencyRate($this->input("currency_id"))'],
            'disbursed_on' => ['before_or_equal:today'],
            'amount' => ['php:new \App\Rules\LcCheck("loan_amount", $this->all(), $id)'],
            'adjusted_amount' => ['lte:amount'],
        ],
        // Logistics & shipment tracking (design 7.10).
        'bookings' => [
            'shipment_id' => ['php:new \App\Rules\ShipmentOpen'],
            'booked_on' => ['before_or_equal:today'],
            'cut_off' => ['php:function ($attribute, $value, $fail) { $etd = $this->input("etd") ?: \Illuminate\Support\Facades\DB::table("shipments")->where("id", $this->input("shipment_id"))->value("etd"); if ($etd && strtotime((string) $value) && substr((string) \Carbon\Carbon::parse($value)->toDateString(), 0, 10) > substr((string) $etd, 0, 10)) { $fail(__("The cargo cut-off has to be on or before the ETD (:d).", ["d" => \Carbon\Carbon::parse($etd)->format("d M Y")])); } }'],
            'container_type' => [
                'php:\Illuminate\Validation\Rule::requiredIf(fn () => \App\Support\Logistics::usesContainers($this->input("shipment_id")))',
                'php:function ($attribute, $value, $fail) { if (! \App\Support\Logistics::usesContainers($this->input("shipment_id"))) { $fail(__("This shipment does not go by sea, so it has no container. Leave this blank.")); } }',
            ],
            'container_qty' => [
                'php:\Illuminate\Validation\Rule::requiredIf(fn () => filled($this->input("container_type")) && $this->input("container_type") !== "LCL")',
                'php:function ($attribute, $value, $fail) { if (! filled($this->input("container_type")) || $this->input("container_type") === "LCL") { $fail(__("Give a number of containers only for a full-container (FCL) booking.")); } }',
            ],
        ],
        'containers' => [
            'shipment_id' => [
                'php:new \App\Rules\ShipmentOpen',
                'php:function ($attribute, $value, $fail) { if (! \App\Support\Logistics::usesContainers($value)) { $fail(__("Only a sea or sea-air shipment goes in containers.")); } }',
            ],
            'container_no' => ['php:new \App\Rules\ContainerNumber($this->input("shipment_id"), $this->route("container"))'],
            'cbm' => ['php:function ($attribute, $value, $fail) { $cap = \App\Support\Logistics::capacity($this->input("size")); if ($cap && is_numeric($value) && (float) $value > $cap) { $fail(__("A :s container holds at most :c CBM.", ["s" => $this->input("size"), "c" => $cap])); } }'],
        ],
        'shipment_events' => [
            'shipment_id' => ['php:new \App\Rules\ShipmentOpen'],
            'event' => ['php:new \App\Rules\ShipmentEvent("event", $this->input("shipment_id"), null, $this->route("shipmentevent"))'],
            'happened_at' => ['before_or_equal:now', 'php:new \App\Rules\ShipmentEvent("time", $this->input("shipment_id"), $this->input("event"), $this->route("shipmentevent"))'],
            'location' => ['required_if:event,departed,transshipment,arrived'],
            'note' => ['required_if:event,delay'],
        ],
        'freight_bills' => [
            'bill_on' => ['before_or_equal:today'],
            'exchange_rate' => ['php:new \App\Rules\BaseCurrencyRate($this->input("currency_id"))'],
            'paid_amount' => ['lte:amount'],
            'paid_on' => ['php:\\Illuminate\\Validation\\Rule::requiredIf(fn () => (float) $this->input("paid_amount") > 0)', 'before_or_equal:today', 'after_or_equal:bill_on'],
            'account_id' => ['php:\\Illuminate\\Validation\\Rule::requiredIf(fn () => (float) $this->input("paid_amount") > 0)', 'php:new \\App\\Rules\\FinanceCheck("pay_account", $this->all(), $id)'],
        ],
        // Export (design 7.9, D07): a shipment carries no more than its orders allow, its papers stay inside
        // what it carries, an EXP carries the whole final invoice, and nothing changes once the goods have left.
        'sales_contracts' => [
            'buyer_id' => ["php:new \\App\\Rules\\FixedOnceLines('sales_contracts', \$this->route('salescontract'), 'sales_contract_orders', 'sales_contract_id')"],
            'currency_id' => ["php:new \\App\\Rules\\FixedOnceLines('sales_contracts', \$this->route('salescontract'), 'sales_contract_orders', 'sales_contract_id')"],
            'contract_on' => ['before_or_equal:today'],
            'value' => ["php:function (\$attribute, \$value, \$fail) { \$id = is_object(\$this->route('salescontract')) ? \$this->route('salescontract')->id : \$this->route('salescontract'); \$used = \$id ? (float) \Illuminate\Support\Facades\DB::table('sales_contract_orders')->where('sales_contract_id', \$id)->sum('value') : 0; if (is_numeric(\$value) && (float) \$value * (1 + (float) \$this->input('tolerance_pct') / 100) + 0.005 < \$used) { \$fail(__('The orders on this contract already come to :v.', ['v' => number_format(\$used, 2)])); } }"],
        ],
        'sales_contract_orders' => [
            'order_id' => ["php:new \\App\\Rules\\ContractOrder(\$this->input('sales_contract_id'))"],
            'value' => ["php:new \\App\\Rules\\ContractOrder(\$this->input('sales_contract_id'), \$this->input('order_id'), \$this->route('salescontractorder'))"],
        ],
        'proforma_invoices' => [
            'order_id' => ["php:function (\$attribute, \$value, \$fail) { if (\Illuminate\Support\Facades\DB::table('orders')->where('id', \$value)->value('order_status') === 'Cancelled') { \$fail(__('This order is cancelled.')); } }"],
            'pi_date' => ['before_or_equal:today'],
            'valid_until' => ['after_or_equal:pi_date'],
        ],
        'shipments' => [
            'buyer_id' => ["php:new \\App\\Rules\\FixedOnceLines('shipments', \$this->route('shipment'), 'shipment_lines', 'shipment_id')"],
            'business_model' => ["php:new \\App\\Rules\\FixedOnceLines('shipments', \$this->route('shipment'), 'shipment_lines', 'shipment_id')"],
            'factory_id' => ["php:new \\App\\Rules\\FixedOnceLines('shipments', \$this->route('shipment'), 'shipment_lines', 'shipment_id')"],
            'discharge_port_id' => ['different:loading_port_id'],
            'eta' => ['after_or_equal:etd'],
            'bl_no' => ['required_with:bl_date'],
            'bl_date' => ['required_with:bl_no', 'after_or_equal:ex_factory_on', 'before_or_equal:today'],
        ],
        'shipment_lines' => [
            'shipment_id' => ['php:new \\App\\Rules\\ShipmentOpen(true)'],
            'order_detail_id' => ["php:new \\App\\Rules\\ShipmentLineOrder(\$this->input('shipment_id'))"],
            'order_delivery_id' => ["php:new \\App\\Rules\\DeliveryOfLine(\$this->input('order_detail_id'))"],
            'qty' => ["php:new \\App\\Rules\\ShipQty(\$this->input('order_detail_id'), \$this->route('shipmentline'))"],
        ],
        'commercial_invoices' => [
            'shipment_id' => ['php:new \\App\\Rules\\ShipmentOpen', "php:new \\App\\Rules\\FixedOnceLines('commercial_invoices', \$this->route('commercialinvoice'), 'ci_lines', 'commercial_invoice_id')"],
            'ci_date' => ['before_or_equal:today'],
            'currency_id' => ["php:new \\App\\Rules\\CiTerms('currency', \$this->input('shipment_id'))"],
            'sales_contract_id' => ['prohibits:lc_id', "php:new \\App\\Rules\\CiTerms('contract', \$this->input('shipment_id'), \$this->input('ci_date'))"],
            'lc_id' => ["php:new \\App\\Rules\\CiTerms('lc', \$this->input('shipment_id'))"],
        ],
        'ci_lines' => [
            'commercial_invoice_id' => ["php:new \\App\\Rules\\DraftDocument('commercial_invoices')"],
            'order_detail_id' => ["php:new \\App\\Rules\\OnShipment('ci', \$this->input('commercial_invoice_id'))"],
            'qty' => ["php:new \\App\\Rules\\OnShipment('ci', \$this->input('commercial_invoice_id'), \$this->input('order_detail_id'), \$this->route('ciline'))"],
        ],
        'packing_lists' => [
            'shipment_id' => ['php:new \\App\\Rules\\ShipmentOpen(true)', "php:new \\App\\Rules\\FixedOnceLines('packing_lists', \$this->route('packinglist'), 'cartons', 'packing_list_id')"],
        ],
        'cartons' => [
            'packing_list_id' => ["php:function (\$attribute, \$value, \$fail) { \$stage = \Illuminate\Support\Facades\DB::table('packing_lists as p')->join('shipments as s', 's.id', '=', 'p.shipment_id')->where('p.id', \$value)->value('s.stage'); if (\$stage && \$stage !== 'draft') { \$fail(__('The shipment has left or is cancelled, so its cartons are fixed.')); } }"],
            'carton_to' => ['gte:carton_from', "php:new \\App\\Rules\\CartonRange(\$this->input('packing_list_id'), \$this->input('carton_from'), \$this->route('carton'))"],
            'order_detail_id' => ["php:new \\App\\Rules\\OnShipment('carton', \$this->input('packing_list_id'))"],
            'pcs_per_carton' => [
                "php:new \\App\\Rules\\OnShipment('carton', \$this->input('packing_list_id'), \$this->input('order_detail_id'), \$this->route('carton'), \$this->input('carton_from'), \$this->input('carton_to'))",
                "php:function (\$attribute, \$value, \$fail) { \$ratio = \\App\\Support\\Export::parseRatio(\$this->input('size_ratio')); if (\$ratio && is_numeric(\$value) && array_sum(\$ratio) !== (int) \$value) { \$fail(__('The size ratio adds up to :n pcs a carton.', ['n' => array_sum(\$ratio)])); } }",
            ],
            'size_ratio' => ["php:function (\$attribute, \$value, \$fail) { if (\\App\\Support\\Export::parseRatio(\$value) === null) { \$fail(__('Write the ratio as size:pieces, for example S:2, M:4, L:4, XL:2.')); } }"],
            'gross_kg' => ['gte:net_kg'],
        ],
        'coo_records' => ['shipment_id' => ['php:new \\App\\Rules\\ShipmentOpen'], 'issued_on' => ['before_or_equal:today']],
        'shipping_instructions' => ['shipment_id' => ['php:new \\App\\Rules\\ShipmentOpen'], 'sent_on' => ['before_or_equal:today'], 'consignee' => ['min:10']],
        'doc_checklists' => ['shipment_id' => ['php:new \\App\\Rules\\ShipmentOpen'], 'ready_on' => ['before_or_equal:today']],
        'exp_forms' => [
            'shipment_id' => ['php:new \\App\\Rules\\ShipmentOpen'],
            'commercial_invoice_id' => ['php:new \\App\\Rules\\CiForExp'],
            'issued_on' => ['before_or_equal:today'],
            'submitted_on' => ['after_or_equal:issued_on', 'before_or_equal:today'],
        ],
        'export_declarations' => ['shipment_id' => ['php:new \\App\\Rules\\ShipmentOpen'], 'declared_on' => ['before_or_equal:today']],
        'permits' => [
            'related_id' => ['required_if:related_type,shipment,sales_contract', 'prohibited_if:related_type,company', "php:new \\App\\Rules\\PermitTarget(\$this->input('related_type'))"],
            'issued_on' => ['before_or_equal:today'],
        ],
        // Inventory (design 7.8): receive no more than bought or booked, move or hold no more than is there,
        // and change a GRN, transfer or count only while it is a draft.
        'lots' => ['received_on' => ['before_or_equal:today']],
        'grns' => [
            'warehouse_id' => ["php:new \\App\\Rules\\FixedOnceLines('grns', \$this->route('grn'), 'grn_lines', 'grn_id')"],
            'purchase_id' => ["php:new \\App\\Rules\\FixedOnceLines('grns', \$this->route('grn'), 'grn_lines', 'grn_id')"],
            'material_booking_id' => ['prohibits:purchase_id', "php:new \\App\\Rules\\FixedOnceLines('grns', \$this->route('grn'), 'grn_lines', 'grn_id')"],
            'received_on' => ['before_or_equal:today'],
        ],
        'grn_lines' => [
            'grn_id' => ["php:new \\App\\Rules\\DraftDocument('grns')"],
            'purchase_detail_id' => ["php:new \\App\\Rules\\GrnLineSource(\$this->input('grn_id'))"],
            'product_id' => ["php:new \\App\\Rules\\GrnLineProduct(\$this->input('grn_id'), \$this->input('purchase_detail_id'))"],
            'qty' => ["php:new \\App\\Rules\\GrnLineQty(\$this->input('grn_id'), \$this->input('purchase_detail_id'), \$this->route('grnline'))"],
            'bin_id' => ["php:new \\App\\Rules\\BinInWarehouse(\\Illuminate\\Support\\Facades\\DB::table('grns')->where('id', \$this->input('grn_id'))->value('warehouse_id'))"],
        ],
        'invoice_matches' => [
            'grn_id' => ["php:function (\$attribute, \$value, \$fail) { if (\\Illuminate\\Support\\Facades\\DB::table('grns')->where('id', \$value)->value('stage') !== 'posted') { \$fail(__('Only a posted GRN is matched to a bill.')); } }"],
            'bill_on' => ['before_or_equal:today'],
        ],
        'stock_transfers' => [
            'from_warehouse_id' => ["php:new \\App\\Rules\\FixedOnceLines('stock_transfers', \$this->route('stocktransfer'), 'stock_transfer_lines', 'stock_transfer_id')"],
            'to_warehouse_id' => ['different:from_warehouse_id', "php:new \\App\\Rules\\FixedOnceLines('stock_transfers', \$this->route('stocktransfer'), 'stock_transfer_lines', 'stock_transfer_id')"],
            'transfer_on' => ['before_or_equal:today'],
        ],
        'stock_transfer_lines' => [
            'stock_transfer_id' => ["php:new \\App\\Rules\\DraftDocument('stock_transfers')"],
            'bin_id' => ["php:new \\App\\Rules\\BinInWarehouse(\\Illuminate\\Support\\Facades\\DB::table('stock_transfers')->where('id', \$this->input('stock_transfer_id'))->value('from_warehouse_id'))"],
            'to_bin_id' => ["php:new \\App\\Rules\\BinInWarehouse(\\Illuminate\\Support\\Facades\\DB::table('stock_transfers')->where('id', \$this->input('stock_transfer_id'))->value('to_warehouse_id'))"],
            'qty' => ["php:new \\App\\Rules\\StockAvailable('transfer', \$this->input('product_id'), \\Illuminate\\Support\\Facades\\DB::table('stock_transfers')->where('id', \$this->input('stock_transfer_id'))->value('from_warehouse_id'), \$this->input('lot_id'), \$this->input('bin_id'), \$this->input('stock_transfer_id'), \$this->route('stocktransferline'))"],
        ],
        'stocktakes' => [
            'warehouse_id' => ["php:new \\App\\Rules\\FixedOnceLines('stocktakes', \$this->route('stocktake'), 'stocktake_lines', 'stocktake_id')"],
            'counted_on' => ['before_or_equal:today'],
        ],
        'stocktake_lines' => [
            'stocktake_id' => ["php:new \\App\\Rules\\DraftDocument('stocktakes')"],
            'bin_id' => ["php:new \\App\\Rules\\BinInWarehouse(\\Illuminate\\Support\\Facades\\DB::table('stocktakes')->where('id', \$this->input('stocktake_id'))->value('warehouse_id'))"],
        ],
        'reservations' => [
            'order_id' => ['php:new \\App\\Rules\\OrderReadyForStock'],
            'qty' => ["php:new \\App\\Rules\\StockAvailable('reservation', \$this->input('product_id'), \$this->input('warehouse_id'), null, null, null, \$this->route('reservation'))"],
        ],
        // QC (design 7.7): inspections on a confirmed order, by a factory holding its PO, a lot no bigger than
        // the order or delivery, one final inspection at a time; defects while open, CAPAs once finished.
        'aql_plans' => [
            'aql_critical' => ['php:new \\App\\Rules\\AqlValue', 'lte:aql_major'],
            'aql_major' => ['php:new \\App\\Rules\\AqlValue', 'lte:aql_minor'],
            'aql_minor' => ['php:new \\App\\Rules\\AqlValue', 'gt:0'],
        ],
        'inspections' => [
            'order_id' => ['php:new \\App\\Rules\\OrderReadyForQc'],
            'factory_id' => ["php:new \\App\\Rules\\FactoryHasPo(\$this->input('order_id'))"],
            'type' => ["php:new \\App\\Rules\\FinalInspectionAllowed(\$this->input('order_id'), \$this->input('order_delivery_id'), \$this->route('inspection'))"],
            'inspected_on' => ['before_or_equal:today'],
            'lot_qty' => ["php:new \\App\\Rules\\LotWithinOrder(\$this->input('order_id'), \$this->input('order_delivery_id'))"],
        ],
        'inspection_defects' => [
            'inspection_id' => ['php:new \\App\\Rules\\InspectionState(false)'],
        ],
        'capas' => [
            'inspection_id' => ['php:new \\App\\Rules\\InspectionState(true)'],
            'action' => ['min:10'],
            'due_on' => ["php:new \\App\\Rules\\NotBeforeInspection(\$this->input('inspection_id'))"],
            'closed_on' => ['before_or_equal:today', "php:new \\App\\Rules\\NotBeforeInspection(\$this->input('inspection_id'))"],
        ],
        'lab_tests' => [
            'order_id' => ["php:new \\App\\Rules\\StyleOnOrder(\$this->input('style_id'))", 'php:new \\App\\Rules\\OrderOpen'],
            'sent_on' => ['before_or_equal:today'],
            'result_on' => ['before_or_equal:today', 'required_unless:result,pending'],
            'result' => ["php:\\App\\Support\\Qc::labResultRule(\$this->input('result_on'))"],
        ],
        // Sourcing (design 7.6): a factory PO only on a confirmed order, never more than the line plus
        // tolerance, fixed once issued; production only from a factory holding an issued PO.
        'rfqs' => [
            'order_id' => ["php:Rule::exists('order_details', 'order_id')->whereNull('deleted_at')->where('style_id', \$this->input('style_id'))", 'php:new \\App\\Rules\\OrderOpen'],
        ],
        'rfq_quotes' => [
            'rfq_id' => ['php:new \\App\\Rules\\RfqOpen'],
        ],
        'comparative_statements' => [
            'rfq_id' => ['php:new \\App\\Rules\\RfqOpen'],
            'selected_quote_id' => ['php:new \\App\\Rules\\QuoteStillValid'],
            'reason' => ['min:10'],
        ],
        'nominations' => [
            'order_detail_id' => ['php:new \\App\\Rules\\OrderReadyForSourcing(true)'],
            'qty' => ["php:new \\App\\Rules\\NominationQty(\$this->input('order_detail_id'), \$this->route('nomination'))"],
        ],
        'factory_pos' => [
            'order_id' => ['php:new \\App\\Rules\\OrderReadyForSourcing', "php:new \\App\\Rules\\FactoryPoDraft(\$this->route('factorypo'))", "php:\\App\\Support\\Sourcing::keepOrderRule(\$this->route('factorypo'))"],
        ],
        'factory_po_lines' => [
            'factory_po_id' => ['php:new \\App\\Rules\\FactoryPoDraft'],
            'order_detail_id' => ["php:Rule::exists('order_details', 'id')->whereNull('deleted_at')->where('order_id', \\App\\Models\\Sourcing\\FactoryPo::find(\$this->input('factory_po_id'))?->order_id)"],
            'qty' => ["php:new \\App\\Rules\\PoLineQty(\$this->input('order_detail_id'), \$this->route('factorypoline'))"],
        ],
        'material_bookings' => [
            'order_id' => ['php:new \\App\\Rules\\OrderReadyForSourcing', 'php:new \\App\\Rules\\DirectExportOrder'],
        ],
        'production_updates' => [
            'order_id' => ['php:new \\App\\Rules\\OrderReadyForSourcing'],
            'factory_id' => ["php:new \\App\\Rules\\FactoryHasPo(\$this->input('order_id'))"],
            'report_on' => ['before_or_equal:today'],
            'defect_qty' => ['lte:qty'],
            'qty' => ["php:new \\App\\Rules\\ProductionWithinOrder(\$this->input('order_id'), \$this->input('stage'), \$this->route('productionupdate'))"],
        ],
        'factory_evaluations' => ['evaluated_on' => ['before_or_equal:today']],
        'compliance_audits' => ['audited_on' => ['before_or_equal:today']],
        // Merchandising: quantities stay inside the order line, a late task says why, shares stay inside the commission.
        'order_deliveries' => [
            'order_id' => ['php:new \\App\\Rules\\OrderOpen'],
            'qty' => ["php:new \\App\\Rules\\QtyWithinOrder('order_deliveries', \$this->input('order_id'), \$this->input('order_detail_id'), \$this->route('orderdelivery'))"],
            'destination_port_id' => ["php:new \\App\\Rules\\NotLoadingPort(\$this->input('order_id'))"],
        ],
        'order_size_breakdowns' => [
            'qty' => ["php:new \\App\\Rules\\QtyWithinOrder('order_size_breakdowns', null, \$this->input('order_detail_id'), \$this->route('ordersizebreakdown'))"],
        ],
        'ta_tasks' => [
            'order_id' => ['php:new \\App\\Rules\\OrderOpen'],
            'delay_reason_id' => ["php:new \\App\\Rules\\DelayReasonWhenLate(\$this->input('planned_on'), \$this->input('actual_on'))"],
        ],
        'commission_shares' => [
            'order_id' => ['php:new \\App\\Rules\\OrderOpen'],
            'party_id' => ["php:new \\App\\Rules\\CommissionSharePartyExists(\$this->input('party_type'))"],
            'rate' => ["php:\\App\\Support\\OrderMerch::shareRateRule(\$this->input('basis'))", "php:new \\App\\Rules\\SharesWithinCommission(\$this->input('order_id'), \$this->input('basis'), \$this->route('commissionshare'))"],
        ],
        'cost_sheets' => [
            // Empty basis: taken from the buyer's agreement on save (D03); no agreement means it must be typed.
            'commission_basis' => ["php:new \\App\\Rules\\CommissionTermsKnown(\$this->input('business_model'), \$this->input('buyer_id'), \$this->input('style_id'), \$this->input('qty'))"],
            'commission_rate' => ['required_with:commission_basis', "php:\\App\\Support\\Commission::rateLimitRule(\$this->input('commission_basis'))"],
        ],
        'commission_agreements' => [
            // D04: on the commission-only path someone must pay the commission.
            'payer' => ['required_if:money_path,commission_only'],
            'rate' => ["php:\\App\\Support\\Commission::rateLimitRule(\$this->input('basis'))"],
        ],
        'commission_rules' => [
            'scope_id' => ['required_unless:scope,all', "php:new \\App\\Rules\\CommissionScopeExists(\$this->input('scope'))"],
            'rate' => ["php:\\App\\Support\\Commission::rateLimitRule(\$this->input('basis'))"],
        ],
        'inquiry_items' => [
            // An inquiry's style must be one of that buyer's styles.
            'style_id' => ["php:Rule::exists('styles', 'id')->whereNull('deleted_at')->where('buyer_id', \\App\\Models\\Costing\\Inquiry::find(\$this->input('inquiry_id'))?->buyer_id)"],
        ],
    ],

    /*
    | Field names where the column name reads badly: table => [column => title].
    */
    'titles' => [
        'job_posts' => [
            'code' => 'Post No.', 'title' => 'Job Title', 'department_id' => 'Department', 'designation_id' => 'Designation', 'employment_type' => 'Employment Type',
            'location' => 'Work Place', 'vacancies' => 'Vacancies', 'opens_on' => 'Opens On', 'closes_on' => 'Closes On', 'salary_from' => 'Salary From (BDT/month)',
            'salary_to' => 'Salary To (BDT/month)', 'description' => 'Job Description', 'stage' => 'Stage', 'closed_reason' => 'Why Closed',
        ],
        'applicants' => [
            'job_post_id' => 'Job Post', 'applied_on' => 'Applied On', 'phone' => 'Mobile', 'source' => 'Came Through', 'current_company' => 'Current Company',
            'experience_years' => 'Experience (years)', 'expected_salary' => 'Expected Salary (BDT/month)', 'interview_at' => 'Interview At',
            'interview_score' => 'Interview Score (%)', 'offered_salary' => 'Salary Offered (BDT/month)', 'joining_on' => 'Joining On',
            'rejection_reason' => 'Why Not Taken', 'employee_id' => 'Employee Record', 'stage' => 'Stage',
        ],
        'performance_reviews' => [
            'employee_id' => 'Employee', 'period' => 'Period (2026, 2026-H1, 2026-Q2)', 'reviewer_id' => 'Reviewer', 'reviewed_on' => 'Reviewed On',
            'score' => 'Score (%)', 'rating' => 'Rating', 'comment' => 'Overall Comment', 'strengths' => 'Strengths', 'improvements' => 'To Improve',
            'goals' => 'Goals for Next Period', 'stage' => 'Stage', 'finalised_at' => 'Finalised At',
        ],
        'asset_custodies' => [
            'asset_id' => 'Asset', 'employee_id' => 'Given To', 'qty' => 'Quantity', 'location' => 'Kept At', 'purpose' => 'Purpose', 'given_on' => 'Given On',
            'condition_out' => 'Condition When Given', 'returned_on' => 'Returned On (blank: still held)', 'condition_in' => 'Condition on Return', 'return_note' => 'Return Note',
        ],
        'asset_maintenances' => [
            'asset_id' => 'Asset', 'type' => 'Type', 'vendor_id' => 'Service Provider', 'work_done' => 'Work Done', 'serviced_on' => 'Serviced On',
            'cost' => 'Cost (BDT)', 'invoice_no' => 'Bill No.', 'next_due_on' => 'Next Service Due', 'expense_id' => 'Paid by Expense (optional)', 'remarks' => 'Remarks',
        ],
        'travel_requests' => [
            'code' => 'Trip No.', 'employee_id' => 'Employee', 'purpose' => 'Purpose', 'destination' => 'Destination', 'from_on' => 'Leaving On', 'to_on' => 'Back On',
            'travel_mode' => 'Travel By', 'vehicle_id' => 'Office Vehicle', 'estimated_cost' => 'Expected Cost (BDT)', 'advance' => 'Advance (BDT)',
            'stage' => 'Stage', 'approved_by' => 'Approved By', 'approved_at' => 'Approved At', 'reject_reason' => 'Why Rejected',
            'actual_cost' => 'Actual Cost (BDT)', 'settled_on' => 'Settled On', 'remarks' => 'Remarks',
        ],
        'vehicles' => [
            'reg_no' => 'Registration No.', 'model' => 'Make & Model', 'fuel_type' => 'Fuel', 'branch_id' => 'Branch', 'asset_id' => 'Fixed Asset (optional)',
            'driver_id' => 'Driver', 'fitness_expires_on' => 'Fitness Expires On', 'tax_token_expires_on' => 'Tax Token Expires On',
            'insurance_expires_on' => 'Insurance Expires On', 'route_permit_expires_on' => 'Route Permit Expires On', 'remarks' => 'Remarks',
        ],
        'holidays' => ['holiday_on' => 'Date', 'name' => 'Holiday', 'type' => 'Type', 'remarks' => 'Remarks'],
        'budgets' => [
            'financial_year_id' => 'Financial Year', 'branch_id' => 'Branch (blank: whole company)', 'cost_center_id' => 'Cost Center / Department (blank: all)',
            'name' => 'Budget Name', 'version' => 'Version', 'stage' => 'Stage', 'approved_by' => 'Approved By', 'approved_at' => 'Approved At', 'remarks' => 'Remarks',
        ],
        'cash_forecasts' => [
            'forecast_on' => 'Expected On', 'direction' => 'In or Out', 'description' => 'What It Is', 'account_id' => 'Bank Account (optional)',
            'currency_id' => 'Currency', 'amount' => 'Amount', 'exchange_rate' => 'Rate to BDT', 'base_amount' => 'Amount (BDT)',
            'probability' => 'Probability (%)', 'settled_on' => 'Settled On (blank: still expected)', 'remarks' => 'Remarks',
        ],
        'posting_rules' => [
            'event' => 'Event', 'business_model' => 'Business Model', 'money_path' => 'Money Path',
            'debit_ledger_id' => 'Debit Ledger (blank: from the record)', 'credit_ledger_id' => 'Credit Ledger (blank: from the record)',
            'description' => 'Description', 'is_active' => 'Rule Is On',
        ],
        'period_locks' => ['financial_year_id' => 'Financial Year', 'month' => 'Month', 'locked_at' => 'Locked At', 'locked_by' => 'Locked By', 'remarks' => 'Why Locked'],
        'fx_revaluations' => [
            'revalued_on' => 'Revalue On (month end)', 'currency_id' => 'Currency', 'ledger_account_id' => 'Ledger', 'rate' => 'Closing Rate to BDT',
            'fc_balance' => 'Foreign Balance', 'book_balance' => 'Book Value (BDT)', 'revalued_balance' => 'At Closing Rate (BDT)',
            'gain_loss' => 'Gain (+) / Loss (-)', 'journal_entry_id' => 'Journal Entry', 'remarks' => 'Remarks',
        ],
        'post_costings' => [
            'order_id' => 'Order', 'cost_head_id' => 'Cost Head', 'planned' => 'Planned (cost sheet)', 'actual' => 'Actual', 'currency_id' => 'Currency',
            'exchange_rate' => 'Rate to BDT', 'base_amount' => 'Actual in BDT', 'remarks' => 'Remarks',
        ],
        'bank_statement_lines' => [
            'bank_reconciliation_id' => 'Reconciliation', 'line_on' => 'Date', 'description' => 'Narration', 'debit' => 'Money Out',
            'credit' => 'Money In', 'journal_line_id' => 'Matched Ledger Line',
        ],
        'tax_rates' => ['tax_type' => 'Tax', 'rate' => 'Rate (%)', 'effective_from' => 'In Force From', 'effective_to' => 'In Force To', 'ledger_account_id' => 'Ledger'],
        // Commission income, export money & claims (design 7.12).
        'commission_invoices' => [
            'code' => 'Invoice No.', 'payer_id' => 'Bill To (Payer)', 'order_id' => 'Order', 'shipment_id' => 'Shipment', 'invoice_on' => 'Invoice Date',
            'currency_id' => 'Currency', 'amount' => 'Commission', 'received_amount' => 'Received', 'due_on' => 'Due Date',
        ],
        'commission_receipts' => [
            'code' => 'Receipt No.', 'payer_id' => 'Received From', 'account_id' => 'Into Bank Account', 'received_on' => 'Received On',
            'exchange_rate' => 'Rate to BDT', 'amount' => 'Amount Received', 'bank_charges' => 'Bank Charges', 'bank_ref' => 'Bank Ref. / Swift No.',
        ],
        'commission_receipt_allocations' => ['commission_receipt_id' => 'Money Received', 'commission_invoice_id' => 'Commission Invoice', 'amount' => 'Amount Set Against'],
        'bill_submissions' => [
            'code' => 'Ref.', 'commercial_invoice_id' => 'Commercial Invoice', 'account_id' => 'Collecting Bank Account', 'payment_mode' => 'Payment Terms',
            'tenor_days' => 'D/A Tenor (days)', 'submitted_on' => 'Sent to Bank On', 'amount' => 'Bill Amount', 'due_on' => 'Payment Due', 'bank_ref' => 'Bank Bill No.',
        ],
        'realizations' => [
            'code' => 'Ref.', 'commercial_invoice_id' => 'Commercial Invoice', 'account_id' => 'Credited to Account', 'value_on' => 'Value Date',
            'exchange_rate' => 'Rate to BDT', 'invoice_value' => 'Invoice Value', 'realized_amount' => 'Money Received', 'short_amount' => 'Short (written off)',
            'short_reason' => 'Why Short', 'bank_charges' => 'Bank Charges', 'base_amount' => 'In BDT', 'prc_no' => 'PRC No.',
        ],
        'realization_distributions' => [
            'realization_id' => 'Export Money', 'head' => 'Goes To', 'account_id' => 'Bank Account', 'amount' => 'Amount', 'base_amount' => 'In BDT',
            'reference_id' => 'Settles', 'commission_invoice_id' => 'Commission Invoice', 'factory_payable_id' => 'Factory Payable',
            'btb_acceptance_id' => 'BTB Bill', 'export_loan_id' => 'Packing Credit / EDF', 'remarks' => 'Remarks',
        ],
        'factory_payables' => [
            'code' => 'Ref.', 'factory_id' => 'Factory', 'order_id' => 'Order', 'realization_id' => 'From Export Money', 'amount' => 'Owed to Factory',
            'due_on' => 'Due Date', 'paid_amount' => 'Paid Direct', 'paid_on' => 'Paid On', 'account_id' => 'Paid From Account',
        ],
        'buyer_claims' => [
            'code' => 'Claim No.', 'buyer_id' => 'Buyer', 'order_id' => 'Order', 'shipment_id' => 'Shipment', 'claim_type' => 'Claim For', 'claimed_on' => 'Claim Date',
            'claimed_amount' => 'Claimed', 'agreed_amount' => 'Agreed', 'buyer_share' => 'Buyer Gave Up', 'factory_share' => 'Factory Bears', 'own_share' => 'We Bear',
            'settle_method' => 'Settled By', 'stage' => 'Stage', 'settled_on' => 'Settled On', 'description' => 'What the Buyer Says',
        ],
        'claim_lines' => ['buyer_claim_id' => 'Claim', 'order_detail_id' => 'Order Line', 'defect_code_id' => 'Defect', 'qty' => 'Pcs', 'amount' => 'Amount'],
        'credit_debit_notes' => [
            'code' => 'Note No.', 'note_type' => 'Note', 'party_id' => 'To Party', 'issued_on' => 'Issue Date', 'reference_id' => 'Against',
            'buyer_claim_id' => 'Buyer Claim', 'commission_invoice_id' => 'Commission Invoice', 'factory_payable_id' => 'Factory Payable',
            'currency_id' => 'Currency (blank: from the record)', 'exchange_rate' => 'Rate to BDT', 'amount' => 'Amount', 'reason' => 'Reason',
        ],
        'factory_recoveries' => ['buyer_claim_id' => 'Claim', 'factory_id' => 'Factory', 'amount' => 'Recovered', 'method' => 'How', 'recovered_on' => 'Recovered On', 'account_id' => 'Paid Into (if paid by bank)'],
        'lcs' => [
            'lc_no' => 'LC No.', 'kind' => 'LC Kind', 'is_own' => 'Own LC (in our books)', 'buyer_id' => 'Buyer (Applicant)', 'beneficiary_id' => 'Beneficiary Factory',
            'issuing_bank' => 'Issuing Bank', 'account_id' => 'Our Bank Account (Lien)', 'lc_type' => 'Payment', 'exchange_rate' => 'Rate to BDT',
            'base_amount' => 'In BDT', 'amount' => 'LC Amount', 'freight_amount' => 'Freight in LC Value', 'insurance_amount' => 'Insurance in LC Value',
            'commission_amount' => 'Commission in LC Value', 'tolerance_pct' => 'Tolerance %', 'issued_on' => 'Issue Date', 'expires_on' => 'Expiry Date',
            'last_ship_on' => 'Last Shipment Date', 'presentation_days' => 'Presentation Days', 'partial_allowed' => 'Partial Shipment Allowed',
            'transship_allowed' => 'Transhipment Allowed', 'payment_term_id' => 'Payment Term', 'usance_days' => 'Usance Days',
        ],
        'lc_orders' => ['lc_id' => 'LC', 'order_id' => 'Order', 'value' => 'Value on LC'],
        'lc_amendments' => [
            'lc_id' => 'LC', 'amend_no' => 'Amendment No.', 'amended_on' => 'Amendment Date', 'new_amount' => 'New LC Amount', 'new_expires_on' => 'New Expiry Date',
            'new_last_ship_on' => 'New Last Shipment Date', 'changes' => 'What Changed', 'accepted_on' => 'Accepted On',
        ],
        'btb_lcs' => [
            'btb_no' => 'BTB LC No.', 'master_lc_id' => 'Master LC', 'sales_contract_id' => 'Sales Contract', 'supplier_id' => 'Supplier (Beneficiary)',
            'account_id' => 'Our Bank Account', 'exchange_rate' => 'Rate to BDT', 'base_amount' => 'In BDT', 'amount' => 'BTB Amount', 'margin_pct' => 'Margin %',
            'margin_amount' => 'Margin', 'issued_on' => 'Opening Date', 'expires_on' => 'Expiry Date', 'usance_days' => 'Usance Days',
        ],
        'btb_acceptances' => [
            'btb_lc_id' => 'BTB LC', 'bill_no' => 'Supplier Bill No.', 'docs_received_on' => 'Documents Received', 'accepted_on' => 'Accepted On',
            'amount' => 'Bill Amount', 'maturity_on' => 'Maturity Date', 'paid_on' => 'Paid On',
        ],
        'lc_document_submissions' => [
            'code' => 'Ref.', 'lc_id' => 'LC', 'commercial_invoice_id' => 'Commercial Invoice', 'account_id' => 'Negotiating Bank Account',
            'submitted_on' => 'Submitted On', 'bill_no' => 'Bank Bill No. (FDBC)', 'amount' => 'Bill Amount', 'exchange_rate' => 'Rate to BDT',
            'base_amount' => 'In BDT', 'accepted_on' => 'Accepted On', 'maturity_on' => 'Maturity Date',
        ],
        'discrepancies' => [
            'lc_document_submission_id' => 'Documents', 'kind' => 'Discrepancy', 'is_auto' => 'Found by System', 'description' => 'Details',
            'fee' => 'Discrepancy Fee', 'resolved_on' => 'Settled On',
        ],
        'bank_facilities' => [
            'bank_name' => 'Bank', 'account_id' => 'Our Bank Account', 'facility_type' => 'Limit Type', 'limit_amount' => 'Limit',
            'exchange_rate' => 'Rate to BDT', 'base_amount' => 'In BDT', 'valid_until' => 'Valid Until',
        ],
        'export_loans' => [
            'code' => 'Loan Ref.', 'bank_facility_id' => 'Bank Limit', 'lc_id' => 'Export LC', 'sales_contract_id' => 'Sales Contract',
            'disbursed_on' => 'Disbursed On', 'amount' => 'Loan Amount', 'exchange_rate' => 'Rate to BDT', 'base_amount' => 'In BDT',
            'interest_rate' => 'Interest %', 'due_on' => 'Due On', 'adjusted_amount' => 'Adjusted from Proceeds',
        ],
        'bookings' => [
            'code' => 'Booking Ref.', 'forwarder_id' => 'Forwarder', 'booking_no' => 'Booking No.', 'booked_on' => 'Booked On', 'cut_off' => 'Cargo Cut-off',
            'container_type' => 'Container Type', 'container_qty' => 'Containers', 'vessel' => 'Vessel / Flight', 'etd' => 'ETD',
        ],
        'containers' => ['container_no' => 'Container No.', 'seal_no' => 'Seal No.', 'size' => 'Size', 'cbm' => 'Loaded Volume (CBM)'],
        'shipment_events' => ['event' => 'Event', 'happened_at' => 'Date & Time', 'location' => 'Place', 'note' => 'Note'],
        'freight_bills' => [
            'vendor_id' => 'Billed By', 'cost_head_id' => 'Charge', 'bill_no' => 'Bill No.', 'bill_on' => 'Bill Date', 'due_on' => 'Due On',
            'amount' => 'Bill Amount', 'paid_amount' => 'Paid', 'base_amount' => 'In BDT', 'paid_on' => 'Paid On', 'account_id' => 'Paid From Account',
        ],
        'sales_contracts' => ['code' => 'Contract No.', 'contract_on' => 'Contract Date', 'value' => 'Contract Value', 'tolerance_pct' => 'Tolerance (%)', 'expires_on' => 'Expires On', 'base_amount' => 'Value in BDT'],
        'sales_contract_orders' => ['sales_contract_id' => 'Sales Contract', 'value' => 'Value on Contract'],
        'proforma_invoices' => ['code' => 'PI No.', 'pi_date' => 'PI Date', 'valid_until' => 'Valid Until', 'total' => 'PI Total', 'base_amount' => 'In BDT'],
        'shipments' => [
            'code' => 'Shipment No.', 'business_model' => 'Model', 'ship_mode' => 'Ship Mode', 'loading_port_id' => 'Port of Loading', 'discharge_port_id' => 'Port of Discharge',
            'destination' => 'Final Destination', 'forwarder_id' => 'Forwarder', 'ex_factory_on' => 'Ex-Factory', 'etd' => 'ETD', 'eta' => 'ETA',
            'bl_no' => 'B/L or AWB No.', 'bl_date' => 'B/L or AWB Date', 'vessel' => 'Vessel / Flight',
        ],
        'shipment_lines' => ['order_detail_id' => 'Order Line', 'order_delivery_id' => 'Delivery', 'qty' => 'Qty (pcs)', 'fob_value' => 'FOB Value'],
        'commercial_invoices' => ['code' => 'Invoice No.', 'ci_date' => 'Invoice Date', 'lc_id' => 'Export LC', 'sales_contract_id' => 'Sales Contract', 'total' => 'Invoice Total', 'base_total' => 'In BDT'],
        'ci_lines' => ['commercial_invoice_id' => 'Commercial Invoice', 'order_detail_id' => 'Order Line', 'hs_code_id' => 'HS Code', 'uom_id' => 'Unit', 'unit_price' => 'Unit Price', 'qty' => 'Qty'],
        'packing_lists' => ['code' => 'Packing List No.', 'commercial_invoice_id' => 'Commercial Invoice', 'total_cartons' => 'Cartons', 'net_kg' => 'Net Weight (kg)', 'gross_kg' => 'Gross Weight (kg)', 'cbm' => 'Volume (CBM)'],
        'cartons' => [
            'packing_list_id' => 'Packing List', 'carton_from' => 'Carton From', 'carton_to' => 'Carton To', 'order_detail_id' => 'Order Line', 'color_id' => 'Colour',
            'size_ratio' => 'Size Ratio', 'pcs_per_carton' => 'Pcs / Carton', 'net_kg' => 'Net kg / Carton', 'gross_kg' => 'Gross kg / Carton', 'dims' => 'Carton Size (L x W x H cm)',
        ],
        'coo_records' => ['type' => 'Certificate', 'number' => 'Certificate No.', 'issued_on' => 'Issued On', 'issued_by' => 'Issued By'],
        'shipping_instructions' => ['sent_on' => 'Sent On', 'notify_party' => 'Notify Party', 'consignee' => 'Consignee', 'marks' => 'Shipping Marks'],
        'doc_checklists' => ['doc_type' => 'Document', 'required' => 'Required by Bank', 'ready_on' => 'Ready On'],
        'exp_forms' => [
            'exp_no' => 'EXP No.', 'commercial_invoice_id' => 'Commercial Invoice', 'account_id' => 'AD Bank Account', 'issued_on' => 'Issued On', 'value' => 'EXP Value',
            'submit_due_on' => 'Submit to Bank By', 'submitted_on' => 'Submitted to Bank On', 'repatriation_due_on' => 'Money Due By', 'base_amount' => 'In BDT',
        ],
        'export_declarations' => ['number' => 'Bill of Export No.', 'declared_on' => 'Declared On', 'customs_station' => 'Customs Station', 'cnf_agent_id' => 'C&F Agent', 'assessed_value' => 'Assessed Value'],
        'permits' => ['permit_type' => 'Permit', 'number' => 'Permit No.', 'related_type' => 'For', 'related_id' => 'Record', 'issued_on' => 'Issued On', 'expires_on' => 'Expires On'],
        'bins' => ['code' => 'Bin Code', 'name' => 'Bin Name'],
        'lots' => ['code' => 'Lot No.', 'received_on' => 'Received On', 'expires_on' => 'Expires On'],
        'grns' => ['code' => 'GRN No.', 'received_on' => 'Received On', 'challan_no' => 'Supplier Challan No.', 'purchase_id' => 'Purchase', 'material_booking_id' => 'Material Booking', 'remarks' => 'Remarks'],
        'grn_lines' => ['grn_id' => 'GRN', 'purchase_detail_id' => 'Purchase Line', 'color_id' => 'Colour', 'lot_id' => 'Lot', 'bin_id' => 'Bin', 'uom_id' => 'Unit', 'unit_cost' => 'Unit Cost (BDT)'],
        'invoice_matches' => ['grn_id' => 'GRN', 'bill_no' => 'Supplier Bill No.', 'bill_on' => 'Bill Date', 'bill_amount' => 'Bill Amount (BDT)', 'grn_value' => 'GRN Value (BDT)', 'difference' => 'Difference (BDT)'],
        'stock_transfers' => ['code' => 'Transfer No.', 'from_warehouse_id' => 'From Warehouse', 'to_warehouse_id' => 'To Warehouse', 'transfer_on' => 'Transfer Date'],
        'stock_transfer_lines' => ['stock_transfer_id' => 'Transfer', 'lot_id' => 'Lot', 'bin_id' => 'From Bin', 'to_bin_id' => 'To Bin'],
        'stocktakes' => ['code' => 'Count No.', 'counted_on' => 'Counted On'],
        'stocktake_lines' => ['stocktake_id' => 'Stock Count', 'lot_id' => 'Lot', 'bin_id' => 'Bin', 'system_qty' => 'System Qty', 'counted_qty' => 'Counted Qty'],
        'reservations' => ['order_id' => 'For Order', 'released_at' => 'Released'],
        'aql_plans' => ['aql_critical' => 'Critical AQL', 'aql_major' => 'Major AQL', 'aql_minor' => 'Minor AQL'],
        'inspections' => [
            'code' => 'Inspection No.', 'order_delivery_id' => 'Delivery', 'inspected_on' => 'Inspected On', 'inspector_id' => 'Inspector',
            'third_party_id' => 'Third-party Inspector', 'aql_plan_id' => 'AQL Plan', 'lot_qty' => 'Lot Qty (pcs)', 'sample_qty' => 'Sample',
            'remarks' => 'Inspector Summary',
        ],
        'inspection_defects' => ['defect_code_id' => 'Defect', 'qty' => 'Found'],
        'capas' => ['inspection_id' => 'Inspection', 'root_cause' => 'Root Cause', 'action' => 'Corrective Action', 'owner_id' => 'Responsible', 'due_on' => 'Due On', 'closed_on' => 'Closed On'],
        'lab_tests' => ['lab_id' => 'Lab', 'test_type' => 'Test', 'sent_on' => 'Sent On', 'result_on' => 'Result On', 'report_no' => 'Report No.'],
        'commission_rules' => ['scope_id' => 'Applies To', 'min_qty' => 'From Qty'],
        'commission_agreements' => ['basis' => 'Commission Basis', 'rate' => 'Commission Rate'],
        'cost_sheets' => ['qty' => 'Order Qty', 'final_price' => 'Final FOB Price', 'target_price' => 'Buyer Target Price'],
        'order_deliveries' => ['order_detail_id' => 'Order Line', 'etd' => 'ETD', 'qty' => 'Qty', 'destination_port_id' => 'Destination Port'],
        'order_size_breakdowns' => ['order_detail_id' => 'Order Line'],
        'ta_tasks' => ['planned_on' => 'Planned On', 'actual_on' => 'Done On', 'responsible_id' => 'Responsible'],
        'ta_template_tasks' => ['base' => 'Counted From', 'offset_days' => 'Days (+ after, - before)'],
        'ta_templates' => ['lead_days' => 'Lead Time (days)'],
        'commission_shares' => ['party_id' => 'Paid To', 'party_type' => 'Paid To (type)', 'amount' => 'Share Amount', 'base_amount' => 'In BDT'],
        'rfqs' => ['code' => 'RFQ No.', 'qty' => 'Qty', 'due_on' => 'Quotes Due On'],
        'rfq_quotes' => ['price' => 'Price / pc', 'base_amount' => 'Price in BDT', 'lead_days' => 'Lead Time (days)', 'valid_until' => 'Valid Until'],
        'comparative_statements' => ['rfq_id' => 'RFQ', 'selected_quote_id' => 'Chosen Quote', 'reason' => 'Why this factory', 'approved_at' => 'Approved On'],
        'nominations' => ['order_detail_id' => 'Order Line', 'factory_id' => 'Nominated Factory', 'factory_price' => 'Factory Price / pc', 'base_amount' => 'Value in BDT'],
        'factory_pos' => ['code' => 'PO No.', 'po_date' => 'PO Date', 'ship_on' => 'Ex-Factory By', 'total' => 'PO Value', 'base_total' => 'In BDT', 'business_model' => 'Model'],
        'factory_po_lines' => ['order_detail_id' => 'Order Line', 'price' => 'Price / pc'],
        'material_bookings' => ['code' => 'Booking No.', 'supplier_id' => 'Supplier', 'product_id' => 'Material', 'uom_id' => 'Unit', 'eta' => 'ETA', 'base_amount' => 'Value in BDT'],
        'production_updates' => ['report_on' => 'Report Date', 'qty' => 'Qty (pcs)', 'defect_qty' => 'Defects (pcs)', 'color_id' => 'Colour'],
        'factory_evaluations' => ['score' => 'Score (out of 100)', 'capacity_pcs_month' => 'Capacity (pcs / month)', 'lines' => 'Sewing Lines', 'type' => 'Evaluation Type'],
        'compliance_audits' => ['audit_type' => 'Audit', 'auditor' => 'Audit Firm'],
    ],

    /*
    | How a column reads in lists and show pages where its raw value means nothing: table => [column => expression].
    */
    'display' => [
        'job_posts' => ['stage' => "\App\Support\Hr::label(\App\Support\Hr::POST_STAGES, {var}->stage)", 'employment_type' => "\App\Support\Hr::label(\App\Support\Hr::EMPLOYMENT_TYPES, {var}->employment_type)"],
        'applicants' => ['stage' => "\App\Support\Hr::label(\App\Support\Hr::APPLICANT_STAGES, {var}->stage)"],
        'performance_reviews' => ['stage' => "\App\Support\Hr::label(\App\Support\Hr::REVIEW_STAGES, {var}->stage)", 'rating' => '__({var}->rating)'],
        'travel_requests' => ['stage' => "\App\Support\Hr::label(\App\Support\Hr::TRAVEL_STAGES, {var}->stage)", 'approved_by' => '{var}->approvedBy?->name'],
        'budgets' => [
            'stage' => '__({var}->stage)',
            'approved_by' => '{var}->approvedBy?->name',
        ],
        'cash_forecasts' => ['direction' => "__(\\App\\Support\\Treasury::DIRECTIONS[{var}->direction] ?? {var}->direction)"],
        // Finance: a blank side of a rule shows where it comes from.
        'posting_rules' => [
            'event' => "__(\\App\\Support\\Finance::eventLabel({var}->event))",
            'business_model' => "__(\\App\\Support\\Finance::MODELS[{var}->business_model] ?? {var}->business_model)",
            'money_path' => "__(\\App\\Support\\Finance::PATHS[{var}->money_path] ?? {var}->money_path)",
            'debit_ledger_id' => "{var}->debitLedger ? {var}->debitLedger->code.' '.{var}->debitLedger->name : __(\\App\\Support\\Finance::FROM_LABELS[\\App\\Support\\Finance::blankSide({var}->event, 'debit')] ?? 'Not set')",
            'credit_ledger_id' => "{var}->creditLedger ? {var}->creditLedger->code.' '.{var}->creditLedger->name : __(\\App\\Support\\Finance::FROM_LABELS[\\App\\Support\\Finance::blankSide({var}->event, 'credit')] ?? 'Not set')",
        ],
        'period_locks' => ['month' => "date('F', mktime(0, 0, 0, (int) {var}->month, 1))", 'locked_by' => '{var}->lockedBy?->name', 'financial_year_id' => '{var}->financialYear?->name'],
        'fx_revaluations' => [
            'currency_id' => '{var}->currency?->code', 'ledger_account_id' => "{var}->ledgerAccount ? {var}->ledgerAccount->code.' '.{var}->ledgerAccount->name : ''",
            'journal_entry_id' => '{var}->journalEntry?->entry_no',
        ],
        'tax_rates' => ['ledger_account_id' => "{var}->ledgerAccount ? {var}->ledgerAccount->code.' '.{var}->ledgerAccount->name : ''"],
        'post_costings' => ['order_id' => '{var}->order?->oid', 'currency_id' => '{var}->currency?->code', 'cost_head_id' => '{var}->costHead?->name'],
        'bank_statement_lines' => ['journal_line_id' => "{var}->journalLine ? ({var}->journalLine->journalEntry?->entry_no.' · '.\\Carbon\\Carbon::parse({var}->journalLine->journalEntry?->date)->format('d M Y')) : __('Not matched')"],
        // Commission income, export money & claims.
        'commission_invoices' => [
            'currency_id' => '{var}->currency?->code', 'order_id' => '{var}->order?->oid', 'shipment_id' => '{var}->shipment?->code',
            'due_on' => "collect([{var}->due_on ? \\Carbon\\Carbon::parse({var}->due_on)->format('d M Y') : null, {var}->income_state[1]])->filter()->implode(' · ')",
        ],
        'commission_receipts' => ['currency_id' => '{var}->currency?->code'],
        'commission_receipt_allocations' => ['commission_receipt_id' => '{var}->commissionReceipt?->code', 'commission_invoice_id' => '{var}->commissionInvoice?->code'],
        'bill_submissions' => [
            'currency_id' => '{var}->currency?->code', 'commercial_invoice_id' => '{var}->commercialInvoice?->code',
            'payment_mode' => "__(\\App\\Support\\Income::PAYMENT_MODES[{var}->payment_mode] ?? (string) {var}->payment_mode)",
        ],
        'realizations' => ['currency_id' => '{var}->currency?->code', 'commercial_invoice_id' => '{var}->commercialInvoice?->code'],
        'realization_distributions' => [
            'realization_id' => '{var}->realization?->code', 'reference_id' => '{var}->reference_label',
            'head' => "__(\\App\\Support\\Income::DIST_HEADS[{var}->head] ?? (string) {var}->head)",
        ],
        'factory_payables' => ['currency_id' => '{var}->currency?->code', 'order_id' => '{var}->order?->oid', 'realization_id' => '{var}->realization?->code'],
        'buyer_claims' => [
            'currency_id' => '{var}->currency?->code', 'order_id' => '{var}->order?->oid', 'shipment_id' => '{var}->shipment?->code',
            'claim_type' => "__(\\App\\Support\\Income::CLAIM_TYPES[{var}->claim_type] ?? (string) {var}->claim_type)",
            'stage' => "__(\\App\\Support\\Income::CLAIM_STAGES[{var}->stage] ?? (string) {var}->stage)",
            'settle_method' => "__(\\App\\Support\\Income::SETTLE_METHODS[{var}->settle_method] ?? (string) {var}->settle_method)",
        ],
        'claim_lines' => ['buyer_claim_id' => '{var}->buyerClaim?->code', 'order_detail_id' => '\\App\\Support\\Sourcing::lineLabel({var}->order_detail_id, false)'],
        'credit_debit_notes' => [
            'currency_id' => '{var}->currency?->code', 'reference_id' => '{var}->reference_label',
            'note_type' => "__(\\App\\Support\\Income::NOTE_TYPES[{var}->note_type] ?? (string) {var}->note_type)",
        ],
        'factory_recoveries' => [
            'buyer_claim_id' => '{var}->buyerClaim?->code', 'currency_id' => '{var}->currency?->code',
            'method' => "__(\\App\\Support\\Income::RECOVERY_METHODS[{var}->method] ?? (string) {var}->method)",
        ],
        'lcs' => [
            'kind' => "__(\\App\\Support\\Lc::KINDS[{var}->kind] ?? (string) {var}->kind)", 'lc_type' => "__(\\App\\Support\\Lc::TYPES[{var}->lc_type] ?? (string) {var}->lc_type)",
            'currency_id' => '{var}->currency?->code',
        ],
        'btb_lcs' => ['currency_id' => '{var}->currency?->code', 'master_lc_id' => '{var}->masterLc?->lc_no'],
        'lc_document_submissions' => ['currency_id' => '{var}->currency?->code', 'lc_id' => '{var}->lc?->lc_no', 'commercial_invoice_id' => '{var}->commercialInvoice?->code'],
        'discrepancies' => ['kind' => "__(\\App\\Support\\Lc::DISCREPANCY_KINDS[{var}->kind] ?? (string) {var}->kind)", 'lc_document_submission_id' => '{var}->lcDocumentSubmission?->code'],
        'bank_facilities' => ['facility_type' => "__(\\App\\Support\\Lc::FACILITY_TYPES[{var}->facility_type] ?? (string) {var}->facility_type)", 'currency_id' => '{var}->currency?->code'],
        'export_loans' => ['currency_id' => '{var}->currency?->code', 'lc_id' => '{var}->lc?->lc_no', 'bank_facility_id' => "collect([{var}->bankFacility?->bank_name, strtoupper((string) {var}->bankFacility?->facility_type)])->filter()->implode(' - ')"],
        'lc_orders' => ['lc_id' => '{var}->lc?->lc_no', 'order_id' => "{var}->order ? ({var}->order->oid ?: __('Order #') . {var}->order_id) : ''"],
        'lc_amendments' => ['lc_id' => '{var}->lc?->lc_no', 'new_amount' => "(float) {var}->new_amount > 0 ? \\App\\Lib\\ErpFormat::number({var}->new_amount, 4, 2) : __('No change')"],
        'btb_acceptances' => ['btb_lc_id' => '{var}->btbLc?->btb_no'],
        'bookings' => ['shipment_id' => '{var}->shipment?->code', 'container_type' => "__(\\App\\Support\\Logistics::containerTypes()[{var}->container_type] ?? (string) {var}->container_type)"],
        'containers' => ['shipment_id' => '{var}->shipment?->code', 'size' => "__(\\App\\Support\\Logistics::sizeOptions()[{var}->size] ?? (string) {var}->size)"],
        'shipment_events' => ['shipment_id' => '{var}->shipment?->code', 'event' => '{var}->event_label'],
        'freight_bills' => ['shipment_id' => '{var}->shipment?->code', 'currency_id' => '{var}->currency?->code', 'cost_head_id' => '{var}->costHead?->name'],
        'shipments' => [
            'stage' => '{var}->stage_label', 'business_model' => "__(\\App\\Support\\OrderMerch::MODELS[{var}->business_model] ?? (string) {var}->business_model)",
            'ship_mode' => "__(\\App\\Support\\OrderMerch::SHIP_MODES[{var}->ship_mode] ?? (string) {var}->ship_mode)",
        ],
        'shipment_lines' => ['order_detail_id' => '\\App\\Support\\Sourcing::lineLabel({var}->order_detail_id)', 'order_delivery_id' => '\\App\\Support\\Qc::deliveryLabel({var}->order_delivery_id)'],
        'commercial_invoices' => ['stage' => '{var}->stage_label', 'currency_id' => '{var}->currency?->code', 'shipment_id' => '{var}->shipment?->code', 'lc_id' => "\\Illuminate\\Support\\Facades\\DB::table('lcs')->where('id', {var}->lc_id)->value('lc_no')", 'sales_contract_id' => '{var}->salesContract?->code'],
        'ci_lines' => ['order_detail_id' => '\\App\\Support\\Sourcing::lineLabel({var}->order_detail_id)', 'hs_code_id' => '{var}->hsCode?->code', 'commercial_invoice_id' => '{var}->commercialInvoice?->code'],
        'packing_lists' => ['shipment_id' => '{var}->shipment?->code', 'commercial_invoice_id' => '{var}->commercialInvoice?->code'],
        'cartons' => ['order_detail_id' => '\\App\\Support\\Sourcing::lineLabel({var}->order_detail_id, false)', 'size_ratio' => '{var}->size_ratio_label', 'packing_list_id' => '{var}->packingList?->code'],
        'coo_records' => ['shipment_id' => '{var}->shipment?->code', 'type' => "__(\\App\\Support\\Export::COO_TYPES[{var}->type] ?? (string) {var}->type)"],
        'shipping_instructions' => ['shipment_id' => '{var}->shipment?->code'],
        'doc_checklists' => ['doc_type' => "__(\\App\\Support\\Export::DOC_TYPES[{var}->doc_type] ?? (string) {var}->doc_type)", 'shipment_id' => '{var}->shipment?->code'],
        'exp_forms' => [
            'shipment_id' => '{var}->shipment?->code', 'commercial_invoice_id' => '{var}->commercialInvoice?->code', 'currency_id' => '{var}->currency?->code',
            'submitted_on' => "({var}->submitted_on ? \\Carbon\\Carbon::parse({var}->submitted_on)->format('d M Y') : {var}->exp_state[1])",
        ],
        'export_declarations' => ['shipment_id' => '{var}->shipment?->code', 'customs_station' => "__(\\App\\Support\\Export::CUSTOMS_STATIONS[{var}->customs_station] ?? (string) {var}->customs_station)"],
        'permits' => [
            'permit_type' => "__(\\App\\Support\\Export::PERMIT_TYPES[{var}->permit_type] ?? (string) {var}->permit_type)",
            'related_type' => "__(\\App\\Support\\Export::PERMIT_FOR[{var}->related_type] ?? (string) {var}->related_type)", 'related_id' => '{var}->target_label',
        ],
        'proforma_invoices' => ['order_id' => '{var}->order?->oid', 'currency_id' => '{var}->currency?->code'],
        'sales_contracts' => ['currency_id' => '{var}->currency?->code'],
        'sales_contract_orders' => ['order_id' => '{var}->order?->oid', 'sales_contract_id' => '{var}->salesContract?->code'],
        'grns' => ['stage' => '{var}->stage_label', 'purchase_id' => '{var}->purchase?->pid', 'material_booking_id' => '{var}->materialBooking?->code'],
        'grn_lines' => ['purchase_detail_id' => '\\App\\Support\\Inventory::purchaseLineLabel({var}->purchase_detail_id)', 'lot_id' => '{var}->lot?->code', 'bin_id' => '{var}->bin?->code'],
        'invoice_matches' => ['grn_id' => '{var}->grn?->code', 'purchase_id' => '{var}->purchase?->pid'],
        'stock_transfers' => ['stage' => '{var}->stage_label'],
        'stock_transfer_lines' => ['lot_id' => '{var}->lot?->code', 'bin_id' => '{var}->bin?->code', 'to_bin_id' => '{var}->toBin?->code'],
        'stocktakes' => ['stage' => '{var}->stage_label'],
        'stocktake_lines' => ['lot_id' => '{var}->lot?->code', 'bin_id' => '{var}->bin?->code', 'counted_qty' => "({var}->counted_qty === null ? __('Not counted') : \\App\\Support\\Inventory::qty({var}->counted_qty))"],
        'reservations' => ['order_id' => '{var}->order?->oid', 'released_at' => '{var}->released_label'],
        'aql_plans' => ['aql_critical' => '\\App\\Support\\Qc::aqlLabel({var}->aql_critical)', 'aql_major' => '\\App\\Support\\Qc::aqlLabel({var}->aql_major)', 'aql_minor' => '\\App\\Support\\Qc::aqlLabel({var}->aql_minor)'],
        'inspections' => ['order_id' => '{var}->order?->oid', 'order_delivery_id' => '\\App\\Support\\Qc::deliveryLabel({var}->order_delivery_id)', 'type' => '{var}->type_label', 'result' => '{var}->result_label'],
        'lab_tests' => ['order_id' => '{var}->order?->oid'],
        'commission_rules' => ['scope_id' => '{var}->scope_label'],
        // Currency by its code (USD) so price columns stay narrow; the code is what merchandisers say.
        'cost_sheets' => ['currency_id' => '{var}->currency?->code'],
        'commission_agreements' => ['currency_id' => '{var}->currency?->code'],
        'commission_shares' => ['party_id' => '{var}->party_label', 'currency_id' => '{var}->currency?->code'],
        'rfqs' => ['order_id' => '{var}->order?->oid'],
        'rfq_quotes' => ['currency_id' => '{var}->currency?->code'],
        'comparative_statements' => ['selected_quote_id' => '{var}->choice_label', 'approved_at' => "({var}->approved_at ? \\Carbon\\Carbon::parse({var}->approved_at)->format('d M Y') : __('Waiting for approval'))"],
        'nominations' => ['currency_id' => '{var}->currency?->code', 'order_detail_id' => '\\App\\Support\\Sourcing::lineLabel({var}->order_detail_id)'],
        'factory_po_lines' => ['order_detail_id' => '\\App\\Support\\Sourcing::lineLabel({var}->order_detail_id, false)'],
        'production_updates' => ['order_id' => '{var}->order?->oid'],
        'factory_pos' => ['order_id' => '{var}->order?->oid', 'currency_id' => '{var}->currency?->code', 'stage' => '{var}->stage_label', 'business_model' => "__(\\App\\Support\\OrderMerch::MODELS[{var}->business_model] ?? '')"],
        'material_bookings' => ['order_id' => '{var}->order?->oid', 'currency_id' => '{var}->currency?->code'],
    ],

    /*
    | A field the generic inputs cannot draw: table => [column => partial].
    */
    'custom_fields' => [
        'shipment_lines' => ['order_detail_id' => 'admin.commercial.fields.ship-line'],
        'ci_lines' => ['order_detail_id' => 'admin.commercial.fields.shipment-line'],
        'cartons' => ['order_detail_id' => 'admin.commercial.fields.shipment-line', 'size_ratio' => 'admin.commercial.fields.size-ratio'],
        'permits' => ['related_id' => 'admin.commercial.fields.permit-target'],
        'commission_rules' => ['scope_id' => 'admin.costing.fields.commission-scope'],
        'commission_shares' => ['party_id' => 'admin.merchandising.fields.share-party'],
        'order_deliveries' => ['order_detail_id' => 'admin.merchandising.fields.order-line'],
        'order_size_breakdowns' => ['order_detail_id' => 'admin.merchandising.fields.order-line'],
        'factory_po_lines' => ['order_detail_id' => 'admin.sourcing.fields.po-line'],
        'comparative_statements' => ['selected_quote_id' => 'admin.sourcing.fields.rfq-quote'],
    ],

    /*
    | Extra panels on a show page, above the related lists: table => [partial ...].
    */
    'show_partials' => [
        'job_posts' => ['admin.hr.partials.post-summary'],
        'applicants' => ['admin.hr.partials.applicant-actions'],
        'performance_reviews' => ['admin.hr.partials.review-actions'],
        'travel_requests' => ['admin.hr.partials.trip-actions'],
        'vehicles' => ['admin.hr.partials.vehicle-papers'],
        'budgets' => ['admin.budget.partials.budget-grid'],
        'commission_invoices' => ['admin.realization.partials.invoice-summary'],
        'commission_receipts' => ['admin.realization.partials.receipt-summary'],
        'realizations' => ['admin.realization.partials.realization-summary'],
        'factory_payables' => ['admin.realization.partials.payable-summary'],
        'buyer_claims' => ['admin.claim.partials.claim-summary'],
        'lcs' => ['admin.lc.partials.lc-summary'],
        'btb_lcs' => ['admin.lc.partials.btb-summary'],
        'lc_document_submissions' => ['admin.lc.partials.submission-summary'],
        'bank_facilities' => ['admin.lc.partials.facility-summary'],
        'freight_bills' => ['admin.logistics.partials.bill-summary'],
        'shipments' => ['admin.commercial.partials.shipment-summary', 'admin.logistics.partials.shipment-tracking'],
        'commercial_invoices' => ['admin.commercial.partials.ci-summary'],
        'packing_lists' => ['admin.commercial.partials.pl-summary'],
        'proforma_invoices' => ['admin.commercial.partials.pi-summary'],
        'exp_forms' => ['admin.commercial.partials.exp-summary'],
        'sales_contracts' => ['admin.commercial.partials.contract-summary'],
        'grns' => ['admin.inventory.partials.grn-summary'],
        'stock_transfers' => ['admin.inventory.partials.transfer-summary'],
        'stocktakes' => ['admin.inventory.partials.stocktake-summary'],
        'reservations' => ['admin.inventory.partials.reservation-summary'],
        'inspections' => ['admin.quality.partials.inspection-summary'],
        'aql_plans' => ['admin.quality.partials.aql-preview'],
        'cost_sheets' => ['admin.costing.partials.cost-sheet-summary'],
        'rfqs' => ['admin.sourcing.partials.rfq-compare'],
        'comparative_statements' => ['admin.sourcing.partials.statement-approval'],
        'factory_pos' => ['admin.sourcing.partials.po-summary'],
    ],

    /*
    | Number limits beyond "not below zero": table => [column => value].
    */
    'min_values' => [
        'job_posts' => ['vacancies' => 1],
        'asset_custodies' => ['qty' => 1],
        'cash_forecasts' => ['amount' => 0.01, 'exchange_rate' => 0.000001, 'probability' => 1],
        'fx_revaluations' => ['rate' => 0.000001],
        'post_costings' => ['planned' => 0, 'actual' => 0, 'exchange_rate' => 0.000001],
        'bank_statement_lines' => ['debit' => 0, 'credit' => 0],
        'tax_rates' => ['rate' => 0],
        'period_locks' => ['month' => 1],
        'commission_receipts' => ['amount' => 0.01, 'exchange_rate' => 0.000001],
        'commission_receipt_allocations' => ['amount' => 0.01],
        'bill_submissions' => ['amount' => 0.01, 'tenor_days' => 1],
        'realizations' => ['exchange_rate' => 0.000001],
        'realization_distributions' => ['amount' => 0.01],
        'factory_payables' => ['amount' => 0.01],
        'buyer_claims' => ['claimed_amount' => 0.01],
        'claim_lines' => ['amount' => 0.01],
        'credit_debit_notes' => ['amount' => 0.01, 'exchange_rate' => 0.000001],
        'factory_recoveries' => ['amount' => 0.01],
        'lcs' => ['amount' => 0.01, 'exchange_rate' => 0.000001, 'presentation_days' => 1, 'usance_days' => 1],
        'lc_orders' => ['value' => 0.01],
        'btb_lcs' => ['amount' => 0.01, 'exchange_rate' => 0.000001, 'usance_days' => 1],
        'btb_acceptances' => ['amount' => 0.01],
        'lc_document_submissions' => ['amount' => 0.01],
        'bank_facilities' => ['limit_amount' => 0.01, 'exchange_rate' => 0.000001],
        'export_loans' => ['amount' => 0.01, 'exchange_rate' => 0.000001],
        'bookings' => ['container_qty' => 1],
        'containers' => ['cbm' => 0.01],
        'freight_bills' => ['amount' => 0.01, 'exchange_rate' => 0.000001],
        'sales_contracts' => ['value' => 0.01, 'exchange_rate' => 0.000001],
        'sales_contract_orders' => ['value' => 0.01],
        'shipment_lines' => ['qty' => 1],
        'commercial_invoices' => ['exchange_rate' => 0.000001],
        'ci_lines' => ['qty' => 1],
        'cartons' => ['carton_from' => 1, 'carton_to' => 1, 'pcs_per_carton' => 1, 'net_kg' => 0.01, 'gross_kg' => 0.01],
        'export_declarations' => ['assessed_value' => 0.01],
        'grn_lines' => ['qty' => 0.001],
        'stock_transfer_lines' => ['qty' => 0.001],
        'reservations' => ['qty' => 0.001],
        'invoice_matches' => ['bill_amount' => 0.01],
        'inspections' => ['lot_qty' => 1],
        'inspection_defects' => ['qty' => 1],
        'cost_sheets' => ['exchange_rate' => 0.000001, 'qty' => 1, 'final_price' => 0.0001],
        'cost_sheet_items' => ['consumption' => 0.001],
        'inquiry_items' => ['qty' => 1],
        'commission_rules' => ['priority' => 1],
        'order_deliveries' => ['delivery_no' => 1, 'qty' => 0.001],
        'order_size_breakdowns' => ['qty' => 1],
        'ta_templates' => ['lead_days' => 1],
        'ta_template_tasks' => ['offset_days' => -365, 'sort' => 1],
        'tech_packs' => ['version' => 1], 'boms' => ['version' => 1], 'lab_dips' => ['submit_no' => 1],
        'size_set_items' => ['sort' => 1], 'samples' => ['qty' => 1], 'bom_items' => ['consumption' => 0.001],
        'styles' => ['gsm' => 1],
        'rfqs' => ['qty' => 1],
        'rfq_quotes' => ['price' => 0.0001, 'exchange_rate' => 0.000001, 'lead_days' => 1],
        'nominations' => ['qty' => 1, 'factory_price' => 0.0001, 'exchange_rate' => 0.000001],
        'factory_pos' => ['exchange_rate' => 0.000001],
        'factory_po_lines' => ['qty' => 1, 'price' => 0.0001],
        'material_bookings' => ['qty' => 0.001, 'price' => 0.0001, 'exchange_rate' => 0.000001],
        'production_updates' => ['qty' => 1],
        'factory_evaluations' => ['capacity_pcs_month' => 1, 'lines' => 1],
    ],
    'max_values' => [
        'job_posts' => ['vacancies' => 500],
        'applicants' => ['experience_years' => 60, 'interview_score' => 100],
        'performance_reviews' => ['score' => 100],
        'asset_custodies' => ['qty' => 100000],
        'cash_forecasts' => ['probability' => 100],
        'tax_rates' => ['rate' => 100],
        'period_locks' => ['month' => 12],
        'bill_submissions' => ['tenor_days' => 360],
        'lcs' => ['tolerance_pct' => 10, 'presentation_days' => 60, 'usance_days' => 360],
        'btb_lcs' => ['margin_pct' => 100],
        'export_loans' => ['interest_rate' => 30],
        'bookings' => ['container_qty' => 50],
        'containers' => ['cbm' => 86],
        'sales_contracts' => ['tolerance_pct' => 10],
        'cartons' => ['carton_from' => 99999, 'carton_to' => 99999, 'pcs_per_carton' => 9999, 'net_kg' => 500, 'gross_kg' => 500],
        'shipment_lines' => ['cartons' => 99999],
        'commission_rules' => ['priority' => 99],
        'order_deliveries' => ['delivery_no' => 99],
        'ta_templates' => ['lead_days' => 365],
        'ta_template_tasks' => ['offset_days' => 365, 'sort' => 999],
        'bom_items' => ['wastage_pct' => 100], 'styles' => ['gsm' => 2000], 'lab_dips' => ['submit_no' => 99],
        'rfq_quotes' => ['lead_days' => 365],
        'factory_evaluations' => ['score' => 100, 'lines' => 999],
    ],

    /*
    | A polymorphic id that for now points at one table only: table => [column => table].
    */
    'fk_overrides' => [
        'certificates' => ['holder_id' => 'users'],
        'communications' => ['related_id' => 'users'],
    ],

    /*
    | Format checks: table => [column => regular expression].
    */
    'patterns' => [
        'applicants' => ['phone' => '/^\+?[0-9][0-9\s\-()]{6,19}$/'],
        'vehicles' => ['reg_no' => '/^[A-Za-z][A-Za-z0-9 \-]{3,39}$/'],
        'asset_maintenances' => ['invoice_no' => '/^[A-Za-z0-9][A-Za-z0-9\-\/ .]{1,59}$/'],
        'commission_receipts' => ['bank_ref' => '/^[A-Za-z0-9][A-Za-z0-9\\-\\/ .]{2,59}$/'],
        'bill_submissions' => ['bank_ref' => '/^[A-Za-z0-9][A-Za-z0-9\\-\\/ .]{2,59}$/'],
        'realizations' => ['prc_no' => '/^[A-Za-z0-9][A-Za-z0-9\\-\\/ .]{2,39}$/'],
        'lcs' => ['lc_no' => '/^[A-Za-z0-9][A-Za-z0-9\\-\\/ ]{4,39}$/'],
        'btb_lcs' => ['btb_no' => '/^[A-Za-z0-9][A-Za-z0-9\\-\\/ ]{4,39}$/'],
        'btb_acceptances' => ['bill_no' => '/^[A-Za-z0-9][A-Za-z0-9\\-\\/ ]{2,39}$/'],
        'lc_document_submissions' => ['bill_no' => '/^[A-Za-z0-9][A-Za-z0-9\\-\\/ ]{2,39}$/'],
        'bookings' => ['booking_no' => '/^[A-Za-z0-9][A-Za-z0-9\\-\\/ ]{3,39}$/', 'vessel' => '/^[A-Za-z0-9][A-Za-z0-9 .\\-\\/]{1,59}$/'],
        'containers' => ['seal_no' => '/^[A-Za-z0-9][A-Za-z0-9\\-\\/]{3,19}$/'],
        'freight_bills' => ['bill_no' => '/^[A-Za-z0-9][A-Za-z0-9\\-\\/ ]{2,39}$/'],
        'exp_forms' => ['exp_no' => '/^[A-Za-z0-9][A-Za-z0-9\\-\\/ ]{4,39}$/'],
        'shipments' => ['bl_no' => '/^[A-Za-z0-9][A-Za-z0-9\\-\\/ ]{3,39}$/'],
        'cartons' => ['dims' => '/^\\s*\\d+(\\.\\d+)?\\s*[xX*]\\s*\\d+(\\.\\d+)?\\s*[xX*]\\s*\\d+(\\.\\d+)?\\s*(cm)?\\s*$/'],
        'party_contacts' => ['phone' => '/^\+?[0-9][0-9\s\-()]{6,19}$/'],
        'party_bank_accounts' => ['swift' => '/^[A-Z]{6}[A-Z0-9]{2}([A-Z0-9]{3})?$/'],
    ],

    /*
    | Extra traits for a generated model.
    */
    'model_traits' => [
        'job_posts' => ['App\\Traits\\HrRecord'],
        'applicants' => ['App\\Traits\\HrRecord'],
        'performance_reviews' => ['App\\Traits\\HrRecord'],
        'asset_custodies' => ['App\\Traits\\HrRecord'],
        'asset_maintenances' => ['App\\Traits\\HrRecord'],
        'travel_requests' => ['App\\Traits\\HrRecord'],
        'vehicles' => ['App\\Traits\\HrRecord'],
        'holidays' => ['App\\Traits\\HrRecord'],
        'budgets' => ['App\\Traits\\BudgetRecord'],
        'cash_forecasts' => ['App\\Traits\\BudgetRecord'],
        'posting_rules' => ['App\\Traits\\FinanceRecord'],
        'period_locks' => ['App\\Traits\\FinanceRecord'],
        'fx_revaluations' => ['App\\Traits\\FinanceRecord'],
        'post_costings' => ['App\\Traits\\FinanceRecord'],
        'bank_statement_lines' => ['App\\Traits\\FinanceRecord'],
        'commission_invoices' => ['App\\Traits\\IncomeRecord'],
        'commission_receipts' => ['App\\Traits\\IncomeRecord'],
        'commission_receipt_allocations' => ['App\\Traits\\IncomeRecord'],
        'bill_submissions' => ['App\\Traits\\IncomeRecord'],
        'realizations' => ['App\\Traits\\IncomeRecord'],
        'realization_distributions' => ['App\\Traits\\IncomeRecord'],
        'factory_payables' => ['App\\Traits\\IncomeRecord'],
        'buyer_claims' => ['App\\Traits\\IncomeRecord'],
        'claim_lines' => ['App\\Traits\\IncomeRecord'],
        'credit_debit_notes' => ['App\\Traits\\IncomeRecord'],
        'factory_recoveries' => ['App\\Traits\\IncomeRecord'],
        'lcs' => ['App\\Traits\\LcRecord'],
        'lc_orders' => ['App\\Traits\\LcRecord'],
        'lc_amendments' => ['App\\Traits\\LcRecord'],
        'btb_lcs' => ['App\\Traits\\LcRecord'],
        'btb_acceptances' => ['App\\Traits\\LcRecord'],
        'lc_document_submissions' => ['App\\Traits\\LcRecord'],
        'discrepancies' => ['App\\Traits\\LcRecord'],
        'bank_facilities' => ['App\\Traits\\LcRecord'],
        'export_loans' => ['App\\Traits\\LcRecord'],
        'bookings' => ['App\\Traits\\LogisticsRecord'],
        'containers' => ['App\\Traits\\LogisticsRecord'],
        'shipment_events' => ['App\\Traits\\LogisticsRecord'],
        'freight_bills' => ['App\\Traits\\LogisticsRecord'],
        'shipments' => ['App\\Traits\\ExportDocument'],
        'commercial_invoices' => ['App\\Traits\\ExportDocument'],
        'packing_lists' => ['App\\Traits\\ExportDocument'],
        'proforma_invoices' => ['App\\Traits\\ExportDocument'],
        'sales_contracts' => ['App\\Traits\\ExportDocument'],
        'shipment_lines' => ['App\\Traits\\ExportLine'],
        'ci_lines' => ['App\\Traits\\ExportLine'],
        'cartons' => ['App\\Traits\\ExportLine'],
        'exp_forms' => ['App\\Traits\\ExpFormCalc'],
        'permits' => ['App\\Traits\\DescribesPermitTarget'],
        'grns' => ['App\\Traits\\InventoryDocument'],
        'stock_transfers' => ['App\\Traits\\InventoryDocument'],
        'stocktakes' => ['App\\Traits\\InventoryDocument'],
        'grn_lines' => ['App\\Traits\\InventoryDocumentLine'],
        'stock_transfer_lines' => ['App\\Traits\\InventoryDocumentLine'],
        'stocktake_lines' => ['App\\Traits\\InventoryDocumentLine'],
        'reservations' => ['App\\Traits\\ReservationWorkflow'],
        'invoice_matches' => ['App\\Traits\\InvoiceMatchCalc'],
        'bins' => ['App\\Traits\\GuardsStockPlace'],
        'lots' => ['App\\Traits\\GuardsStockPlace'],
        'inspections' => ['App\\Traits\\InspectionWorkflow'],
        'inspection_defects' => ['App\\Traits\\InspectionDefectCounts'],
        'party_bank_accounts' => ['App\Traits\ResetsBankVerification'],
        'cost_sheets' => ['App\Traits\FillsCommissionFromAgreement'],
        'commission_rules' => ['App\Traits\DescribesCommissionScope'],
        'commission_shares' => ['App\Traits\ComputesCommissionShare'],
        'rfqs' => ['App\Traits\SourcingApproval'],
        'rfq_quotes' => ['App\Traits\SourcingApproval'],
        'comparative_statements' => ['App\Traits\SourcingApproval'],
        'factory_pos' => ['App\Traits\FactoryPoWorkflow'],
        'factory_po_lines' => ['App\Traits\FactoryPoLineTotals'],
    ],

    /*
    | Child lists shown on a record's page: table => [child table => foreign key].
    */
    'children' => [
        'job_posts' => ['applicants' => 'job_post_id'],
        'vehicles' => ['travel_requests' => 'vehicle_id'],
        'commission_invoices' => ['commission_receipt_allocations' => 'commission_invoice_id', 'credit_debit_notes' => 'commission_invoice_id'],
        'commission_receipts' => ['commission_receipt_allocations' => 'commission_receipt_id'],
        'realizations' => ['realization_distributions' => 'realization_id', 'factory_payables' => 'realization_id'],
        'factory_payables' => ['credit_debit_notes' => 'factory_payable_id'],
        'buyer_claims' => ['claim_lines' => 'buyer_claim_id', 'factory_recoveries' => 'buyer_claim_id', 'credit_debit_notes' => 'buyer_claim_id'],
        'lcs' => [
            'lc_orders' => 'lc_id', 'lc_amendments' => 'lc_id', 'btb_lcs' => 'master_lc_id', 'commercial_invoices' => 'lc_id',
            'lc_document_submissions' => 'lc_id', 'export_loans' => 'lc_id',
        ],
        'btb_lcs' => ['btb_acceptances' => 'btb_lc_id'],
        'lc_document_submissions' => ['discrepancies' => 'lc_document_submission_id'],
        'bank_facilities' => ['export_loans' => 'bank_facility_id'],
        'shipments' => [
            'shipment_lines' => 'shipment_id', 'commercial_invoices' => 'shipment_id', 'packing_lists' => 'shipment_id', 'doc_checklists' => 'shipment_id',
            'coo_records' => 'shipment_id', 'shipping_instructions' => 'shipment_id', 'exp_forms' => 'shipment_id', 'export_declarations' => 'shipment_id',
            'bookings' => 'shipment_id', 'containers' => 'shipment_id', 'shipment_events' => 'shipment_id', 'freight_bills' => 'shipment_id',
        ],
        'commercial_invoices' => ['ci_lines' => 'commercial_invoice_id', 'exp_forms' => 'commercial_invoice_id', 'bill_submissions' => 'commercial_invoice_id', 'realizations' => 'commercial_invoice_id'],
        'packing_lists' => ['cartons' => 'packing_list_id'],
        'sales_contracts' => ['sales_contract_orders' => 'sales_contract_id'],
        'grns' => ['grn_lines' => 'grn_id', 'invoice_matches' => 'grn_id'],
        'stock_transfers' => ['stock_transfer_lines' => 'stock_transfer_id'],
        'stocktakes' => ['stocktake_lines' => 'stocktake_id'],
        'inspections' => ['inspection_defects' => 'inspection_id', 'capas' => 'inspection_id'],
        'buyer_visits' => ['buyer_visit_members' => 'buyer_visit_id', 'buyer_visit_expenses' => 'buyer_visit_id'],
        'size_sets' => ['size_set_items' => 'size_set_id'],
        'boms' => ['bom_items' => 'bom_id'],
        'samples' => ['sample_comments' => 'sample_id'],
        'cost_sheets' => ['cost_sheet_items' => 'cost_sheet_id'],
        'inquiries' => ['inquiry_items' => 'inquiry_id'],
        'commission_agreements' => ['commission_rules' => 'commission_agreement_id'],
        'ta_templates' => ['ta_template_tasks' => 'ta_template_id'],
        'rfqs' => ['rfq_quotes' => 'rfq_id', 'comparative_statements' => 'rfq_id'],
        'factory_pos' => ['factory_po_lines' => 'factory_po_id'],
        'styles' => [
            'style_colors' => 'style_id', 'tech_packs' => 'style_id', 'boms' => 'style_id',
            'samples' => 'style_id', 'lab_dips' => 'style_id', 'trims_approvals' => 'style_id',
        ],
    ],

    /*
    | Date pairs: the second may not be before the first.
    */
    'date_ranges' => [
        ['invoice_on', 'due_on'],
        ['claimed_on', 'settled_on'],
        // LC & banking: shipment before expiry, and each step of a bill after the one before it.
        ['last_ship_on', 'expires_on'],
        ['issued_on', 'last_ship_on'],
        ['new_last_ship_on', 'new_expires_on'],
        ['amended_on', 'accepted_on'],
        ['docs_received_on', 'accepted_on'],
        ['submitted_on', 'accepted_on'],
        ['accepted_on', 'maturity_on'],
        ['accepted_on', 'paid_on'],
        ['disbursed_on', 'due_on'],
        ['booked_on', 'cut_off'],
        ['booked_on', 'etd'],
        ['bill_on', 'due_on'],
        ['contract_on', 'expires_on'],
        ['pi_date', 'valid_until'],
        ['etd', 'eta'],
        ['received_on', 'expires_on'],
        ['sent_on', 'result_on'],
        ['starts_on', 'ends_on'],
        ['effective_from', 'effective_to'],
        ['from_on', 'to_on'],
        ['valid_from', 'valid_until'],
        ['given_on', 'returned_on'],
        ['opens_on', 'closes_on'],
        ['serviced_on', 'next_due_on'],
        ['arrive_on', 'leave_on'],
        ['issued_on', 'expires_on'],
        ['submitted_on', 'result_on'],
        ['valid_from', 'valid_to'],
        ['received_on', 'due_on'],
        ['ex_factory_on', 'etd'],
        ['po_date', 'ship_on'],
        ['evaluated_on', 'valid_until'],
        ['audited_on', 'valid_until'],
    ],

    /*
    | Fixed choices for code columns, as table => column => [value => label].
    | The form shows a dropdown and the request accepts only these values.
    */
    'column_options' => [
        'job_posts' => ['employment_type' => \App\Support\Hr::EMPLOYMENT_TYPES, 'stage' => \App\Support\Hr::POST_STAGES],
        'applicants' => ['source' => \App\Support\Hr::SOURCES, 'stage' => ['applied' => 'Applied', 'shortlisted' => 'Shortlisted', 'interview' => 'Interview', 'offered' => 'Offered', 'rejected' => 'Rejected', 'withdrawn' => 'Withdrawn']],
        'asset_custodies' => ['condition_out' => \App\Support\Hr::CONDITIONS, 'condition_in' => \App\Support\Hr::RETURN_CONDITIONS],
        'asset_maintenances' => ['type' => \App\Support\Hr::MAINTENANCE_TYPES],
        'travel_requests' => ['travel_mode' => \App\Support\Hr::TRAVEL_MODES],
        'vehicles' => ['fuel_type' => \App\Support\Hr::FUEL_TYPES],
        'cash_forecasts' => ['direction' => \App\Support\Treasury::DIRECTIONS],
        'posting_rules' => [
            'event' => array_map(fn ($e) => $e[0], \App\Support\Finance::EVENTS),
            'business_model' => \App\Support\Finance::MODELS,
            'money_path' => \App\Support\Finance::PATHS,
        ],
        'period_locks' => ['month' => [1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April', 5 => 'May', 6 => 'June', 7 => 'July',
            8 => 'August', 9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December']],
        // Commission income, export money & claims.
        'bill_submissions' => ['payment_mode' => \App\Support\Income::PAYMENT_MODES],
        'realization_distributions' => ['head' => \App\Support\Income::DIST_HEADS],
        'buyer_claims' => ['claim_type' => \App\Support\Income::CLAIM_TYPES, 'stage' => \App\Support\Income::CLAIM_STAGES, 'settle_method' => \App\Support\Income::SETTLE_METHODS],
        'credit_debit_notes' => ['note_type' => \App\Support\Income::NOTE_TYPES],
        'factory_recoveries' => ['method' => \App\Support\Income::RECOVERY_METHODS],
        // LC & banking.
        'lcs' => ['kind' => \App\Support\Lc::KINDS, 'lc_type' => \App\Support\Lc::TYPES],
        'bank_facilities' => ['facility_type' => \App\Support\Lc::FACILITY_TYPES],
        'discrepancies' => ['kind' => \App\Support\Lc::DISCREPANCY_KINDS],
        // Logistics & shipment tracking.
        'bookings' => ['container_type' => \App\Support\Logistics::containerTypes()],
        'containers' => ['size' => \App\Support\Logistics::sizeOptions()],
        'shipment_events' => ['event' => \App\Support\Logistics::eventOptions()],
        // Export documents & customs.
        'shipments' => ['business_model' => \App\Support\OrderMerch::MODELS, 'ship_mode' => \App\Support\OrderMerch::SHIP_MODES],
        'coo_records' => ['type' => \App\Support\Export::COO_TYPES],
        'doc_checklists' => ['doc_type' => \App\Support\Export::DOC_TYPES],
        'export_declarations' => ['customs_station' => \App\Support\Export::CUSTOMS_STATIONS],
        'permits' => ['permit_type' => \App\Support\Export::PERMIT_TYPES, 'related_type' => \App\Support\Export::PERMIT_FOR],
        // Inventory & warehouse.
        'warehouses' => ['type' => \App\Support\Inventory::WAREHOUSE_TYPES],
        // QC & compliance.
        'inspections' => ['type' => ['inline' => 'Inline', 'pre_final' => 'Pre-final', 'final' => 'Final']],
        'inspection_defects' => ['severity' => ['critical' => 'Critical', 'major' => 'Major', 'minor' => 'Minor']],
        'lab_tests' => [
            'test_type' => [
                'composition' => 'Fibre composition', 'color_fastness' => 'Colour fastness', 'shrinkage' => 'Dimensional stability (shrinkage)',
                'pilling' => 'Pilling', 'strength' => 'Tensile / seam strength', 'weight' => 'Fabric weight (GSM)', 'ph' => 'pH value',
                'azo' => 'Azo dyes / restricted chemicals', 'formaldehyde' => 'Formaldehyde', 'flammability' => 'Flammability', 'other' => 'Other',
            ],
            'result' => ['pending' => 'Waiting for result', 'pass' => 'Pass', 'fail' => 'Fail'],
        ],
        // Sourcing & production.
        'factory_evaluations' => [
            'type' => ['initial' => 'Initial (new factory)', 'periodic' => 'Periodic review', 'capacity' => 'Capacity check', 'technical' => 'Technical audit'],
            'grade' => ['A' => 'A - preferred', 'B' => 'B - approved', 'C' => 'C - approved with conditions', 'D' => 'D - not approved'],
        ],
        'compliance_audits' => [
            'audit_type' => [
                'bsci' => 'amfori BSCI', 'smeta' => 'Sedex SMETA', 'wrap' => 'WRAP', 'rsc' => 'RSC building safety', 'fire' => 'Fire safety',
                'buyer_coc' => 'Buyer code of conduct', 'chemical' => 'Chemical (ZDHC)', 'other' => 'Other',
            ],
            'result' => ['pass' => 'Pass', 'conditional' => 'Pass with corrective actions', 'fail' => 'Fail'],
        ],
        'production_updates' => ['stage' => ['cutting' => 'Cutting', 'sewing' => 'Sewing', 'finishing' => 'Finishing', 'packing' => 'Packing']],
        // Merchandising & order.
        'order_deliveries' => ['ship_mode' => ['sea' => 'Sea', 'air' => 'Air', 'sea_air' => 'Sea-air', 'road' => 'Road', 'courier' => 'Courier']],
        'ta_templates' => ['business_model' => ['agency' => 'Buying house commission', 'direct' => 'Direct export', 'both' => 'Both']],
        'ta_template_tasks' => ['base' => ['order_date' => 'Order date', 'confirmed_on' => 'Order confirmation', 'ex_factory' => 'First ex-factory date']],
        'commission_shares' => [
            'party_type' => ['agent' => 'Agent (party)', 'employee' => 'Employee'],
            'basis' => ['percent' => 'Percent of the order commission', 'per_piece' => 'Per piece', 'fixed' => 'Fixed amount'],
        ],
        // D03: how commission is counted; D04: who pays it and how the money moves.
        'cost_sheets' => [
            'business_model' => ['commission' => 'Buying house commission', 'direct_export' => 'Direct export'],
            'commission_basis' => ['percent' => 'Percent of FOB', 'per_piece' => 'Per piece', 'per_dozen' => 'Per dozen', 'per_order' => 'Per order (fixed)'],
        ],
        'commission_agreements' => [
            'payer' => ['buyer' => 'Buyer pays', 'factory' => 'Factory pays'],
            'money_path' => ['pass_through' => 'Full payment through buying house', 'commission_only' => 'Commission only (buyer pays factory direct)'],
            'basis' => ['percent' => 'Percent of FOB', 'per_piece' => 'Per piece', 'per_dozen' => 'Per dozen', 'per_order' => 'Per order (fixed)'],
        ],
        'commission_rules' => [
            'scope' => ['all' => 'Whole agreement', 'product_category' => 'Product category', 'style' => 'Style'],
            'basis' => ['percent' => 'Percent of FOB', 'per_piece' => 'Per piece', 'per_dozen' => 'Per dozen', 'per_order' => 'Per order (fixed)'],
        ],
        'ports' => ['type' => ['sea' => 'Sea port', 'air' => 'Airport', 'land' => 'Land port']],
        'payment_terms' => ['type' => [
            'lc_sight' => 'LC at sight', 'lc_usance' => 'LC usance', 'tt_advance' => 'TT in advance',
            'tt_after' => 'TT after shipment', 'dp' => 'D/P', 'da' => 'D/A', 'cad' => 'CAD', 'open' => 'Open account',
        ]],
        'asset_categories' => ['depreciation_method' => ['straight_line' => 'Straight line', 'reducing_balance' => 'Reducing balance']],
        'defect_codes' => ['severity' => ['critical' => 'Critical', 'major' => 'Major', 'minor' => 'Minor']],
        'aql_plans' => ['inspection_level' => [
            'I' => 'General I', 'II' => 'General II', 'III' => 'General III',
            'S-1' => 'Special S-1', 'S-2' => 'Special S-2', 'S-3' => 'Special S-3', 'S-4' => 'Special S-4',
        ]],
        'tax_rates' => ['tax_type' => ['vat' => 'VAT', 'ait' => 'AIT', 'tds' => 'TDS', 'vds' => 'VDS']],
        'holidays' => ['type' => ['public' => 'Public holiday', 'festival' => 'Festival', 'weekly' => 'Weekly off', 'company' => 'Company holiday']],
        'party_addresses' => ['type' => ['bill_to' => 'Bill to', 'ship_to' => 'Ship to', 'notify' => 'Notify party', 'office' => 'Office', 'factory' => 'Factory', 'warehouse' => 'Warehouse']],
        'certificates' => [
            'holder_type' => ['App\Models\User' => 'Party'],
            'type' => [
                'trade_licence' => 'Trade licence', 'irc' => 'IRC (import)', 'erc' => 'ERC (export)', 'bond_licence' => 'Bond licence',
                'bgmea' => 'BGMEA membership', 'bkmea' => 'BKMEA membership', 'fire' => 'Fire licence', 'environment' => 'Environment clearance',
                'rsc' => 'RSC / building safety', 'bsci' => 'amfori BSCI', 'sedex' => 'Sedex / SMETA', 'wrap' => 'WRAP',
                'oeko_tex' => 'OEKO-TEX', 'gots' => 'GOTS', 'iso' => 'ISO', 'other' => 'Other',
            ],
        ],
        'opportunities' => [
            'stage' => ['lead' => 'Lead', 'qualified' => 'Qualified', 'quotation' => 'Quotation sent', 'negotiation' => 'Negotiation', 'won' => 'Won', 'lost' => 'Lost'],
            'source' => ['existing_buyer' => 'Existing buyer', 'referral' => 'Referral', 'trade_fair' => 'Trade fair', 'email' => 'Email', 'website' => 'Website', 'visit' => 'Visit', 'other' => 'Other'],
        ],
        'communications' => [
            'related_type' => ['App\Models\User' => 'Party'],
            'type' => ['call' => 'Phone call', 'meeting' => 'Meeting', 'email' => 'Email', 'visit' => 'Visit', 'video' => 'Video call', 'message' => 'Message'],
        ],
        'styles' => ['gender' => ['men' => 'Men', 'women' => 'Women', 'boys' => 'Boys', 'girls' => 'Girls', 'unisex' => 'Unisex', 'kids' => 'Kids', 'baby' => 'Baby']],
        'samples' => ['result' => ['pending' => 'Pending', 'approved' => 'Approved', 'approved_with_comments' => 'Approved with comments', 'resubmit' => 'Resubmit', 'rejected' => 'Rejected']],
        'sample_comments' => ['result' => ['pending' => 'Pending', 'approved' => 'Approved', 'approved_with_comments' => 'Approved with comments', 'resubmit' => 'Resubmit', 'rejected' => 'Rejected']],
        'lab_dips' => ['result' => ['pending' => 'Pending', 'approved' => 'Approved', 'approved_with_comments' => 'Approved with comments', 'resubmit' => 'Resubmit', 'rejected' => 'Rejected']],
        'trims_approvals' => ['result' => ['pending' => 'Pending', 'approved' => 'Approved', 'approved_with_comments' => 'Approved with comments', 'resubmit' => 'Resubmit', 'rejected' => 'Rejected']],
        'cost_heads' => ['group' => [
            'fabric' => 'Fabric', 'trims' => 'Trims & accessories', 'cm' => 'CM (making)', 'wash' => 'Washing',
            'print' => 'Print & embroidery', 'test' => 'Testing', 'freight' => 'Freight', 'commission' => 'Commission', 'other' => 'Other',
        ]],
    ],

    /*
    | Words shown differently in titles, labels and menus.
    */
    'words' => [
        'Fx Revaluations' => 'FX Revaluations', 'Fx Revaluation' => 'FX Revaluation', 'Period Locks' => 'Month Locks', 'Period Lock' => 'Month Lock',
        'Post Costings' => 'Post Costing', 'Post Costing' => 'Post Costing',
        'Commission Receipt Allocations' => 'Invoices Paid', 'Commission Receipt Allocation' => 'Invoice Paid',
        'Realization Distributions' => 'Money Shared Out', 'Realization Distribution' => 'Money Share',
        'Realizations' => 'Export Money Received', 'Realization' => 'Export Money',
        'Bill Submissions' => 'Bills for Collection', 'Bill Submission' => 'Bill for Collection',
        'Credit Debit Notes' => 'Credit & Debit Notes', 'Credit Debit Note' => 'Credit / Debit Note',
        'Factory Recoveries' => 'Recoveries from Factory', 'Factory Recovery' => 'Recovery from Factory',
        'Commission Receipts' => 'Commission Received', 'Commission Receipt' => 'Commission Received',
        'Uoms' => 'Units of Measure', 'Uom' => 'UOM', 'Hs' => 'HS', 'Aql' => 'AQL', 'Bn' => '(Bangla)',
        'Pct' => '%', 'Lc' => 'LC', 'Btb' => 'BTB', 'Exp' => 'EXP', 'Grn' => 'GRN', 'Grns' => 'GRNs', 'Bom' => 'BOM',
        'Boms' => 'BOMs', 'Rfq' => 'RFQ', 'Rfqs' => 'RFQs', 'Capa' => 'CAPA', 'Capas' => 'CAPAs', 'Coo' => 'COO',
        'Ta' => 'T&A', 'Fx' => 'FX', 'Po' => 'PO', 'Pos' => 'POs', 'Ci' => 'CI', 'Sod' => 'SoD', 'Reg No' => 'Reg. No.', 'Holiday On' => 'Date', 'Swift' => 'SWIFT', 'User' => 'Party', 'Account No' => 'Account No.', 'Related' => 'Party', 'Holder' => 'Party',
        'Stocktakes' => 'Stock Counts', 'Stocktake' => 'Stock Count', 'Invoice Matches' => 'Bill Matches', 'Invoice Match' => 'Bill Match',
        'Ci Lines' => 'Invoice Lines', 'Ci Line' => 'Invoice Line', 'Coo Records' => 'Certificates of Origin', 'Coo Record' => 'Certificate of Origin', 'COO Records' => 'Certificates of Origin', 'COO Record' => 'Certificate of Origin',
        'Exp Forms' => 'EXP Forms', 'Exp Form' => 'EXP Form', 'Export Declarations' => 'Bills of Export', 'Export Declaration' => 'Bill of Export',
        'Doc Checklists' => 'Document Checklist', 'Doc Checklist' => 'Checklist Item',
        'Shipment Events' => 'Tracking Events', 'Shipment Event' => 'Tracking Event', 'Cbm' => 'CBM',
        'BTB Lcs' => 'BTB LCs', 'Lcs' => 'Export LCs', 'LC Orders' => 'Orders on LC', 'LC Order' => 'Order on LC',
        'LC Document Submissions' => 'Documents to Bank', 'LC Document Submission' => 'Documents to Bank', 'Bank Facilities' => 'Bank Limits', 'Bank Facility' => 'Bank Limit',
        'Export Loans' => 'Packing Credit & EDF',
    ],
];
