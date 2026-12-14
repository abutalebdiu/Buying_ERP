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
        'HR' => 'HR & Payroll',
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
];
