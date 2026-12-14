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
        // Party & CRM: a contact, address or bank account always belongs to a party.
        'party_contacts.user_id', 'party_addresses.user_id', 'party_addresses.type', 'party_addresses.address',
        'party_bank_accounts.user_id', 'party_bank_accounts.bank_name', 'party_bank_accounts.account_name', 'party_bank_accounts.account_no',
        'certificates.holder_type', 'certificates.holder_id', 'certificates.type', 'certificates.number',
        'buyer_brands.buyer_id', 'communications.related_type', 'communications.related_id', 'communications.type',
        'communications.subject', 'communications.happened_at', 'buyer_visits.buyer_id', 'buyer_visits.arrive_on',
        'buyer_visit_expenses.spent_on', 'buyer_visit_expenses.currency_id', 'opportunities.currency_id',
    ],

    /*
    | Columns left off the form (filled by the system or by a later step).
    */
    'form_exclude' => ['party_bank_accounts.verified_by', 'buyer_visit_expenses.expense_id'],

    /*
    | Columns worked out on save: column => [a, b] means a x b (BDT value = amount x rate).
    */
    'computed' => [
        'opportunities' => ['base_amount' => ['expected_value', 'exchange_rate']],
        'buyer_visit_expenses' => ['base_amount' => ['amount', 'exchange_rate']],
    ],

    /*
    | How a row of a related table is named in dropdowns, where the default (code, name ...) is not right.
    */
    'label_columns' => ['users' => ['code', 'company_name']],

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
    'model_traits' => ['party_bank_accounts' => ['App\Traits\ResetsBankVerification']],

    /*
    | Child lists shown on a record's page: table => [child table => foreign key].
    */
    'children' => [
        'buyer_visits' => ['buyer_visit_members' => 'buyer_visit_id', 'buyer_visit_expenses' => 'buyer_visit_id'],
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
    ],

    /*
    | Fixed choices for code columns, as table => column => [value => label].
    | The form shows a dropdown and the request accepts only these values.
    */
    'column_options' => [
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
