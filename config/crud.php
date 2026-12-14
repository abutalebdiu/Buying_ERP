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
        'Inventory' => 'Inventory & Warehouse',
        'Setting' => 'ERP Setup',
        'Lc' => 'LC & Banking',
        'HR' => 'HR Setup',
        'Crm' => 'Party & CRM',
        'Sample' => 'Product & Sample',
        'Costing' => 'Costing & Commission',
        'Quality' => 'QC & Compliance',
        'Finance' => 'Finance Setup',
    ],

    // Icon per module in the sidebar (Bootstrap Icons). Used by erp:make-crud.
    'module_icons' => [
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
    'optional_columns' => ['grn_lines.unit_cost', 'grn_lines.uom_id'],

    'form_exclude' => [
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
    'unique_rules' => [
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
            'type' => ["php:new \\App\\Rules\\FinalInspectionAllowed(\$this->input('order_id'), \$this->input('order_delivery_id'), \$this->route('inspection')?->id ?? \$this->route('inspection'))"],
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
            'qty' => ["php:new \\App\\Rules\\NominationQty(\$this->input('order_detail_id'), \$this->route('nomination')?->id ?? \$this->route('nomination'))"],
        ],
        'factory_pos' => [
            'order_id' => ['php:new \\App\\Rules\\OrderReadyForSourcing', "php:new \\App\\Rules\\FactoryPoDraft(\$this->route('factorypo')?->id ?? \$this->route('factorypo'))", "php:\\App\\Support\\Sourcing::keepOrderRule(\$this->route('factorypo'))"],
        ],
        'factory_po_lines' => [
            'factory_po_id' => ['php:new \\App\\Rules\\FactoryPoDraft'],
            'order_detail_id' => ["php:Rule::exists('order_details', 'id')->whereNull('deleted_at')->where('order_id', \\App\\Models\\Sourcing\\FactoryPo::find(\$this->input('factory_po_id'))?->order_id)"],
            'qty' => ["php:new \\App\\Rules\\PoLineQty(\$this->input('order_detail_id'), \$this->route('factorypoline')?->id ?? \$this->route('factorypoline'))"],
        ],
        'material_bookings' => [
            'order_id' => ['php:new \\App\\Rules\\OrderReadyForSourcing', 'php:new \\App\\Rules\\DirectExportOrder'],
        ],
        'production_updates' => [
            'order_id' => ['php:new \\App\\Rules\\OrderReadyForSourcing'],
            'factory_id' => ["php:new \\App\\Rules\\FactoryHasPo(\$this->input('order_id'))"],
            'report_on' => ['before_or_equal:today'],
            'defect_qty' => ['lte:qty'],
            'qty' => ["php:new \\App\\Rules\\ProductionWithinOrder(\$this->input('order_id'), \$this->input('stage'), \$this->route('productionupdate')?->id ?? \$this->route('productionupdate'))"],
        ],
        'factory_evaluations' => ['evaluated_on' => ['before_or_equal:today']],
        'compliance_audits' => ['audited_on' => ['before_or_equal:today']],
        // Merchandising: quantities stay inside the order line, a late task says why, shares stay inside the commission.
        'order_deliveries' => [
            'order_id' => ['php:new \\App\\Rules\\OrderOpen'],
            'qty' => ["php:new \\App\\Rules\\QtyWithinOrder('order_deliveries', \$this->input('order_id'), \$this->input('order_detail_id'), \$this->route('orderdelivery')?->id ?? \$this->route('orderdelivery'))"],
            'destination_port_id' => ["php:new \\App\\Rules\\NotLoadingPort(\$this->input('order_id'))"],
        ],
        'order_size_breakdowns' => [
            'qty' => ["php:new \\App\\Rules\\QtyWithinOrder('order_size_breakdowns', null, \$this->input('order_detail_id'), \$this->route('ordersizebreakdown')?->id ?? \$this->route('ordersizebreakdown'))"],
        ],
        'ta_tasks' => [
            'order_id' => ['php:new \\App\\Rules\\OrderOpen'],
            'delay_reason_id' => ["php:new \\App\\Rules\\DelayReasonWhenLate(\$this->input('planned_on'), \$this->input('actual_on'))"],
        ],
        'commission_shares' => [
            'order_id' => ['php:new \\App\\Rules\\OrderOpen'],
            'party_id' => ["php:new \\App\\Rules\\CommissionSharePartyExists(\$this->input('party_type'))"],
            'rate' => ["php:\\App\\Support\\OrderMerch::shareRateRule(\$this->input('basis'))", "php:new \\App\\Rules\\SharesWithinCommission(\$this->input('order_id'), \$this->input('basis'), \$this->route('commissionshare')?->id ?? \$this->route('commissionshare'))"],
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
        'party_contacts' => ['phone' => '/^\+?[0-9][0-9\s\-()]{6,19}$/'],
        'party_bank_accounts' => ['swift' => '/^[A-Z]{6}[A-Z0-9]{2}([A-Z0-9]{3})?$/'],
    ],

    /*
    | Extra traits for a generated model.
    */
    'model_traits' => [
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
        ['received_on', 'expires_on'],
        ['sent_on', 'result_on'],
        ['starts_on', 'ends_on'],
        ['effective_from', 'effective_to'],
        ['from_on', 'to_on'],
        ['valid_from', 'valid_until'],
        ['given_on', 'returned_on'],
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
        'Uoms' => 'Units of Measure', 'Uom' => 'UOM', 'Hs' => 'HS', 'Aql' => 'AQL', 'Bn' => '(Bangla)',
        'Pct' => '%', 'Lc' => 'LC', 'Btb' => 'BTB', 'Exp' => 'EXP', 'Grn' => 'GRN', 'Grns' => 'GRNs', 'Bom' => 'BOM',
        'Boms' => 'BOMs', 'Rfq' => 'RFQ', 'Rfqs' => 'RFQs', 'Capa' => 'CAPA', 'Capas' => 'CAPAs', 'Coo' => 'COO',
        'Ta' => 'T&A', 'Fx' => 'FX', 'Po' => 'PO', 'Pos' => 'POs', 'Ci' => 'CI', 'Sod' => 'SoD', 'Reg No' => 'Reg. No.', 'Holiday On' => 'Date', 'Swift' => 'SWIFT', 'User' => 'Party', 'Account No' => 'Account No.', 'Related' => 'Party', 'Holder' => 'Party',
        'Stocktakes' => 'Stock Counts', 'Stocktake' => 'Stock Count', 'Invoice Matches' => 'Bill Matches', 'Invoice Match' => 'Bill Match',
    ],
];
