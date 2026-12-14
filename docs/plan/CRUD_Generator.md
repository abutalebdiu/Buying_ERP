# CRUD generator (erp:make-crud)

Makes a full admin screen set for one table, in the same layout, menu and components as the existing screens.

## Use

```
php artisan erp:make-crud currencies --module=Setting
php artisan erp:make-crud exchange_rates --module=Setting --label="Exchange Rates"
php artisan permission:sync
```

Options: `--module` (folder and menu group), `--route` (route name, default lower-case model name), `--label` (menu text), `--no-menu`, `--force` (overwrite).

## What it writes

- Controller `app/Http/Controllers/Admin/{Module}/{Model}Controller.php` (AjaxTable list, search, PDF/Excel export, store/update/soft delete with entry/edit/deleted user).
- Form request `app/Http/Requests/Admin/{Module}/{Model}Request.php` with rules read from the table: required/nullable, string max/size, integer/numeric with min:0, date, enum `in:`, foreign key `exists:`, unique (also multi-column, ignoring the current row), status Active/Inactive.
- Model `app/Models/{Module}/{Model}.php` (casts, belongsTo relations, entryuser/edituser/deleteuser, SoftDeletes, scopeActive).
- Views `resources/views/admin/{module}/{plural}/` view, create, edit, show, inc/table, inc/form.
- One route line in `routes/admin_crud.php` and one menu item in `resources/menus/erp_crud_menu.php`.

Stubs live in `resources/stubs/crud/`; settings in `config/crud.php`; styles in `public/assets/admin/css/erp-crud.css`.

## Look

Two looks, switched for all generated screens at once without regenerating: `ERP_CRUD_STYLE=a` (light, default) or `ERP_CRUD_STYLE=b` (blue header band) in `.env`.

## Business rules (config/crud.php)

- `required_columns`: columns required on every form (name, title) even where the table allows null.
- `column_options`: fixed choices for code columns (port type, payment term type, defect severity, AQL level, tax type, holiday type, depreciation method, cost head group). The form shows a dropdown and only these values are accepted.
- `date_ranges`: an end date may not be before its start (ends_on / starts_on, effective_to / effective_from, ...).
- A row cannot be its own parent (parent_id, base_uom_id).
- `words`: how short words read in titles and messages (UOM, HS, AQL, Name (Bangla)).

Change a rule, then run the command again with `--force` for that table.

## Screens made so far (look A)

| Menu | Tables |
|---|---|
| ERP Setup | currencies, exchange_rates, branches, cost_centers, uoms, incoterms, payment_terms, ports, hs_codes, seasons |
| Product & Sample | colors, sizes, sample_types |
| Costing | cost_heads |
| Merchandising | delay_reasons |
| QC & Compliance | defect_codes, aql_plans |
| Finance Setup | tax_rates, asset_categories |
| HR Setup | designations, holidays, vehicles |
