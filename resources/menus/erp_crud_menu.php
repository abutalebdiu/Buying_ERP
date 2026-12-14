<?php

/*
| Sidebar menu for screens made by `php artisan erp:make-crud`.
| The generator adds an item under its module; edit labels, icons and order freely.
| module => ['label' => ..., 'icon' => ..., 'items' => [[route, label, icon], ...]]
*/

return array (
  'Setting' => 
  array (
    'label' => 'ERP Setup',
    'icon' => 'bi bi-gear',
    'items' => 
    array (
      0 => 
      array (
        'route' => 'admin.currency.index',
        'label' => 'Currencies',
        'icon' => 'bi bi-circle',
      ),
      1 => 
      array (
        'route' => 'admin.exchangerate.index',
        'label' => 'Exchange Rates',
        'icon' => 'bi bi-circle',
      ),
      2 => 
      array (
        'route' => 'admin.branch.index',
        'label' => 'Branches',
        'icon' => 'bi bi-circle',
      ),
      3 => 
      array (
        'route' => 'admin.costcenter.index',
        'label' => 'Cost Centers',
        'icon' => 'bi bi-circle',
      ),
      4 => 
      array (
        'route' => 'admin.uom.index',
        'label' => 'Units of Measure',
        'icon' => 'bi bi-circle',
      ),
      5 => 
      array (
        'route' => 'admin.incoterm.index',
        'label' => 'Incoterms',
        'icon' => 'bi bi-circle',
      ),
      6 => 
      array (
        'route' => 'admin.paymentterm.index',
        'label' => 'Payment Terms',
        'icon' => 'bi bi-circle',
      ),
      7 => 
      array (
        'route' => 'admin.port.index',
        'label' => 'Ports',
        'icon' => 'bi bi-circle',
      ),
      8 => 
      array (
        'route' => 'admin.hscode.index',
        'label' => 'HS Codes',
        'icon' => 'bi bi-circle',
      ),
      9 => 
      array (
        'route' => 'admin.season.index',
        'label' => 'Seasons',
        'icon' => 'bi bi-circle',
      ),
    ),
  ),
  'Sample' => 
  array (
    'label' => 'Product & Sample',
    'icon' => 'bi bi-palette',
    'items' => 
    array (
      0 => 
      array (
        'route' => 'admin.color.index',
        'label' => 'Colors',
        'icon' => 'bi bi-circle',
      ),
      1 => 
      array (
        'route' => 'admin.size.index',
        'label' => 'Sizes',
        'icon' => 'bi bi-circle',
      ),
      2 => 
      array (
        'route' => 'admin.sampletype.index',
        'label' => 'Sample Types',
        'icon' => 'bi bi-circle',
      ),
    ),
  ),
  'Costing' => 
  array (
    'label' => 'Costing',
    'icon' => 'bi bi-calculator',
    'items' => 
    array (
      0 => 
      array (
        'route' => 'admin.costhead.index',
        'label' => 'Cost Heads',
        'icon' => 'bi bi-circle',
      ),
    ),
  ),
  'Merchandising' => 
  array (
    'label' => 'Merchandising',
    'icon' => 'bi bi-bag',
    'items' => 
    array (
      0 => 
      array (
        'route' => 'admin.delayreason.index',
        'label' => 'Delay Reasons',
        'icon' => 'bi bi-circle',
      ),
    ),
  ),
  'Quality' => 
  array (
    'label' => 'QC & Compliance',
    'icon' => 'bi bi-patch-check',
    'items' => 
    array (
      0 => 
      array (
        'route' => 'admin.defectcode.index',
        'label' => 'Defect Codes',
        'icon' => 'bi bi-circle',
      ),
      1 => 
      array (
        'route' => 'admin.aqlplan.index',
        'label' => 'AQL Plans',
        'icon' => 'bi bi-circle',
      ),
    ),
  ),
  'Finance' => 
  array (
    'label' => 'Finance Setup',
    'icon' => 'bi bi-journal-text',
    'items' => 
    array (
      0 => 
      array (
        'route' => 'admin.taxrate.index',
        'label' => 'Tax Rates',
        'icon' => 'bi bi-circle',
      ),
      1 => 
      array (
        'route' => 'admin.assetcategory.index',
        'label' => 'Asset Categories',
        'icon' => 'bi bi-circle',
      ),
    ),
  ),
);
