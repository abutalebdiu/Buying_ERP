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

## Samples

`currencies` and `exchange_rates` (module Setting, menu "ERP Setup").
