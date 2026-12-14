<?php

/*
| Sidebar menu for screens made by `php artisan erp:make-crud`.
| The generator adds an item under its module; edit labels, icons and order freely.
| module => ['label' => ..., 'icon' => ..., 'items' => [[route, label, icon], ...]]
*/

return [
    'Setting' => [
        'label' => 'ERP Setup',
        'icon' => 'bi bi-gear',
        'items' => [
            [
                'route' => 'admin.currency.index',
                'label' => 'Currencies',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.exchangerate.index',
                'label' => 'Exchange Rates',
                'icon' => 'bi bi-circle',
            ],
        ],
    ],
];
