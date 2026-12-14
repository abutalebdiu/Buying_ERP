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
    ],

    /*
    | Columns left off the form (filled by the system or by a later step).
    */
    'form_exclude' => [
        'party_bank_accounts.verified_by', 'buyer_visit_expenses.expense_id', 'cost_sheets.revision',
        // A commission share's amount, currency and BDT value come from its order (App\Traits\ComputesCommissionShare).
        'commission_shares.amount', 'commission_shares.currency_id', 'commission_shares.exchange_rate', 'commission_shares.base_amount',
    ],

    /*
    | Columns worked out on save: column => [a, b] means a x b (BDT value = amount x rate).
    */
    'computed' => [
        'opportunities' => ['base_amount' => ['expected_value', 'exchange_rate']],
        'buyer_visit_expenses' => ['base_amount' => ['amount', 'exchange_rate']],
        'cost_sheet_items' => ['amount' => ['consumption', 'unit_price']],
        'cost_sheets' => ['base_amount' => ['final_price', 'qty', 'exchange_rate']],
    ],

    /*
    | How a row of a related table is named in dropdowns, where the default (code, name ...) is not right.
    */
    'label_columns' => [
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
    ],

    /*
    | A dropdown label built with SQL from more than one table: table => expression.
    */
    'label_sql' => [
        // An order reads by its number and buyer; an order line by its order and style (or product).
        'orders' => "concat(ifnull(oid, concat('Order #', id)), ifnull(concat(' - ', (select code from users where users.id = orders.customer_id)), ''))",
        'order_details' => "concat((select ifnull(oid, concat('Order #', orders.id)) from orders where orders.id = order_details.order_id), ' - ', ifnull((select style_no from styles where styles.id = order_details.style_id), (select name from products where products.id = order_details.product_id)))",
        'styles' => "concat(style_no, ifnull(concat(' - ', (select code from users where users.id = styles.buyer_id)), ''))",
        'boms' => "concat((select style_no from styles where styles.id = boms.style_id), ' - BOM v', ifnull(version, ''))",
        'samples' => "concat(code, ifnull(concat(' - ', (select style_no from styles where styles.id = samples.style_id)), ''))",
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
    ],

    /*
    | A dropdown row must belong to another field on the same form: table => [column => [their column => form field]].
    */
    'fk_match' => [
        'styles' => ['buyer_brand_id' => ['buyer_id' => 'buyer_id']],
        // A cost sheet's style must be one of the chosen buyer's styles.
        'cost_sheets' => ['style_id' => ['buyer_id' => 'buyer_id']],
        // A delivery line must be a line of the same order.
        'order_deliveries' => ['order_detail_id' => ['order_id' => 'order_id']],
    ],

    /*
    | The columns a list (and a child table on a show page) shows, in order, for tables too wide to show whole.
    */
    'list_columns' => [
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
    ],

    /*
    | Unique checks with no database index: table => [[columns, the one the user types last at the end]].
    */
    'unique_rules' => [
        'boms' => [['style_id', 'version']],
        'lab_dips' => [['style_id', 'color_id', 'submit_no']],
        'trims_approvals' => [['style_id', 'product_id', 'submitted_on']],
        'order_deliveries' => [['order_id', 'delivery_no']],
        'ta_template_tasks' => [['ta_template_id', 'name']],
    ],

    /*
    | Rules a column type cannot say: table => [column => [rule ...]]. "php:" writes the rule as code.
    */
    'extra_rules' => [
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
        'commission_rules' => ['scope_id' => 'Applies To', 'min_qty' => 'From Qty'],
        'commission_agreements' => ['basis' => 'Commission Basis', 'rate' => 'Commission Rate'],
        'cost_sheets' => ['qty' => 'Order Qty', 'final_price' => 'Final FOB Price', 'target_price' => 'Buyer Target Price'],
        'order_deliveries' => ['order_detail_id' => 'Order Line', 'etd' => 'ETD', 'qty' => 'Qty', 'destination_port_id' => 'Destination Port'],
        'order_size_breakdowns' => ['order_detail_id' => 'Order Line'],
        'ta_tasks' => ['planned_on' => 'Planned On', 'actual_on' => 'Done On', 'responsible_id' => 'Responsible'],
        'ta_template_tasks' => ['base' => 'Counted From', 'offset_days' => 'Days (+ after, - before)'],
        'ta_templates' => ['lead_days' => 'Lead Time (days)'],
        'commission_shares' => ['party_id' => 'Paid To', 'party_type' => 'Paid To (type)', 'amount' => 'Share Amount', 'base_amount' => 'In BDT'],
    ],

    /*
    | How a column reads in lists and show pages where its raw value means nothing: table => [column => expression].
    */
    'display' => [
        'commission_rules' => ['scope_id' => '{var}->scope_label'],
        // Currency by its code (USD) so price columns stay narrow; the code is what merchandisers say.
        'cost_sheets' => ['currency_id' => '{var}->currency?->code'],
        'commission_agreements' => ['currency_id' => '{var}->currency?->code'],
        'commission_shares' => ['party_id' => '{var}->party_label', 'currency_id' => '{var}->currency?->code'],
    ],

    /*
    | A field the generic inputs cannot draw: table => [column => partial].
    */
    'custom_fields' => [
        'commission_rules' => ['scope_id' => 'admin.costing.fields.commission-scope'],
        'commission_shares' => ['party_id' => 'admin.merchandising.fields.share-party'],
        'order_deliveries' => ['order_detail_id' => 'admin.merchandising.fields.order-line'],
        'order_size_breakdowns' => ['order_detail_id' => 'admin.merchandising.fields.order-line'],
    ],

    /*
    | Extra panels on a show page, above the related lists: table => [partial ...].
    */
    'show_partials' => [
        'cost_sheets' => ['admin.costing.partials.cost-sheet-summary'],
    ],

    /*
    | Number limits beyond "not below zero": table => [column => value].
    */
    'min_values' => [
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
    ],
    'max_values' => [
        'commission_rules' => ['priority' => 99],
        'order_deliveries' => ['delivery_no' => 99],
        'ta_templates' => ['lead_days' => 365],
        'ta_template_tasks' => ['offset_days' => 365, 'sort' => 999],
        'bom_items' => ['wastage_pct' => 100], 'styles' => ['gsm' => 2000], 'lab_dips' => ['submit_no' => 99],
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
        'party_bank_accounts' => ['App\Traits\ResetsBankVerification'],
        'cost_sheets' => ['App\Traits\FillsCommissionFromAgreement'],
        'commission_rules' => ['App\Traits\DescribesCommissionScope'],
        'commission_shares' => ['App\Traits\ComputesCommissionShare'],
    ],

    /*
    | Child lists shown on a record's page: table => [child table => foreign key].
    */
    'children' => [
        'buyer_visits' => ['buyer_visit_members' => 'buyer_visit_id', 'buyer_visit_expenses' => 'buyer_visit_id'],
        'size_sets' => ['size_set_items' => 'size_set_id'],
        'boms' => ['bom_items' => 'bom_id'],
        'samples' => ['sample_comments' => 'sample_id'],
        'cost_sheets' => ['cost_sheet_items' => 'cost_sheet_id'],
        'inquiries' => ['inquiry_items' => 'inquiry_id'],
        'commission_agreements' => ['commission_rules' => 'commission_agreement_id'],
        'ta_templates' => ['ta_template_tasks' => 'ta_template_id'],
        'styles' => [
            'style_colors' => 'style_id', 'tech_packs' => 'style_id', 'boms' => 'style_id',
            'samples' => 'style_id', 'lab_dips' => 'style_id', 'trims_approvals' => 'style_id',
        ],
    ],

    /*
    | Date pairs: the second may not be before the first.
    */
    'date_ranges' => [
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
    ],

    /*
    | Fixed choices for code columns, as table => column => [value => label].
    | The form shows a dropdown and the request accepts only these values.
    */
    'column_options' => [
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
    ],
];
