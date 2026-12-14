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
        'Sample' => 'Product & Sample',
        'Quality' => 'QC & Compliance',
        'Finance' => 'Finance Setup',
    ],

    // Icon per module in the sidebar (Bootstrap Icons). Used by erp:make-crud.
    'module_icons' => [
        'Setting' => 'bi bi-gear',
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
    'required_columns' => ['name', 'title'],

    /*
    | Date pairs: the second may not be before the first.
    */
    'date_ranges' => [
        ['starts_on', 'ends_on'],
        ['effective_from', 'effective_to'],
        ['from_on', 'to_on'],
        ['valid_from', 'valid_until'],
        ['given_on', 'returned_on'],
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
        'Ta' => 'T&A', 'Fx' => 'FX', 'Po' => 'PO', 'Pos' => 'POs', 'Ci' => 'CI', 'Sod' => 'SoD', 'Reg No' => 'Reg. No.', 'Holiday On' => 'Date',
    ],
];
