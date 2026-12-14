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
- `words`: how short words read in titles and messages (UOM, HS, AQL, Name (Bangla), User -> Party).
- `required_columns` also takes `table.column` (e.g. `party_bank_accounts.account_no`).
- `fk_filters`: a party dropdown shows only the right party types (buyer_id: buyer/customer, factory_id: factory, vendor_id: supplier/hotel/transport/forwarder/C&F/agent ...); the server check uses the same filter.
- `patterns`: a regex per column (SWIFT/BIC, phone).
- `form_exclude` and `computed`: columns the form never shows; `computed` fills them on save as the product of its fields, any number of them (base_amount = amount x exchange_rate; a cost sheet's base_amount = final price x qty x rate; a cost line's amount = consumption x unit price).
- `fk_overrides`: a polymorphic id that points at one table for now (certificates.holder_id, communications.related_id -> users).
- `children`: child tables listed on the parent's show page with their own Add/Edit/Delete, which come back to the parent page (only local /admin/ paths are accepted as the way back).
- `model_traits`: extra model traits (party_bank_accounts: verification cleared when the account changes).
- `images`: picture columns and their folder under public/ (styles.image). Upload, replace or remove; JPG/PNG/WEBP up to 4 MB, scaled down to 1200 px, saved under a random name (ErpImages trait).
- `label_columns` / `label_sql`: what a dropdown shows. `label_sql` builds it from other tables (a BOM reads "HM-TEE-2701 - BOM v1", a sample "SMP-27-001 - HM-TEE-2701").
- `fk_match`: a dropdown row must belong to another field on the form (styles.buyer_brand_id must be a brand of the chosen buyer).
- `unique_rules`: unique keys the table has no index for (BOM version within a style, lab dip submit no within a style and colour). Deleted rows do not block them. A two-column key, from an index or from here, puts its message on the column typed last.
- `min_values` / `max_values`: number limits beyond "not below zero" (versions start at 1, wastage % at most 100, GSM 1 to 2000).
- `list_columns`: the few columns a wide table lists, in order (styles, samples, BOM items, lab dips); everything still shows on the show page.

- `extra_rules`: more checks on a column, added after the generated ones. A string starting with `php:` is written as code (a rule object such as `CommissionTermsKnown`).
- `custom_fields`: a hand-written form field (Blade partial) for one column (a commission rule's Applies To lists categories or this buyer's styles, depending on Scope).
- `show_partials`: hand-written cards on a show page, above the child lists (the cost sheet's price build-up, order value and revisions).
- `titles`: the label of one column on one table (final_price is "Final FOB Price" on cost sheets).
- `display`: how a value reads on the list and show page (a rule's Applies To reads "Style: HM-TEE-2701"; currency shows its code).

Change a rule, then run the command again with `--force` for that table.

## Screens made so far (look A)

| Menu | Tables |
|---|---|
| ERP Setup | currencies, exchange_rates, branches, cost_centers, uoms, incoterms, payment_terms, ports, hs_codes, seasons |
| Product & Sample | styles (with photo), size_sets (+ sizes), boms (+ items), samples (+ buyer comments), lab_dips, trims_approvals, style_colors, tech_packs, colors, sizes, sample_types |
| Costing & Commission | cost_sheets (+ lines, revisions), inquiries (+ style lines), commission_agreements (+ rules), cost_heads |
| Merchandising | Order Board and order page (hand-written, on `orders`), order_deliveries, order_size_breakdowns, ta_templates (+ tasks), ta_tasks, commission_shares, order_revisions, delay_reasons |
| QC & Compliance | defect_codes, aql_plans |
| Finance Setup | tax_rates, asset_categories |
| HR Setup | designations, holidays, vehicles |
| Party & CRM | parties (hand-written screen on `users`), party_contacts, party_addresses, party_bank_accounts, certificates, buyer_brands, opportunities, communications, buyer_visits (+ members and expenses on the visit page) |

The Party page (`admin.party.*`) shows everything about one party on one page; contacts, addresses, bank accounts, certificates, brands, opportunities, communication log and visits are added from there. A bank account is verified by a second user (`admin.party.verifybank`); whoever added or changed it cannot verify it.

The Style page shows everything about one style: its colours, tech packs, BOMs, samples, lab dips and trims approvals are added from there and come back to it. A BOM page lists its items, a sample page its buyer comments, a size set page its sizes. BOM items take materials only (item type fabric, trim, accessory, packing), a style's product must be a finished good, trims approvals take trims, accessories and packing.

Costing & Commission (Decisions Master D03, D04, D06):

- A cost sheet is for one style of one buyer, as a buying-house commission or a direct export. Its page shows the price build-up (cost lines by group, factory price, commission or margin, final FOB, against the buyer's target), the order value in the sheet's currency and in BDT, and the commission on the order.
- Commission basis is percent of FOB, per piece, per dozen or per order. A percent cannot pass 100. Above 5% the page warns (Bangladesh Bank limit on foreign agent commission); change the limit with the setting `commission.warn_above_pct`.
- On a commission sheet with no basis typed, the basis and rate come from the buyer's active agreement: a style rule first, then a category rule, then the whole agreement; higher priority and the highest "from qty" not above the order qty win. With no agreement in force the basis must be typed.
- An agreement says the money path: full payment through the buying house, or commission only (then who pays, buyer or factory, is required).
- "Save as revision" keeps a copy of the sheet and its lines with a reason (`admin.costsheet.revise`); each revision opens on its own page.

Merchandising & Order (design 7.5, Decisions Master D02, D03, D04, D06):

- The existing sales order is the order: it is made and priced on the order screen (`admin.order.*`, products, quantities, prices, VAT/AIT, payments). A buyer can now take an order there as well as a trading customer. The order screen has a Merchandising button.
- The order page (`admin.ordermerch.show`, menu Merchandising > Order Board) adds the merchandising terms: business model (buying-house commission or direct export), money path, season, brand, merchandiser, currency and rate to BDT, incoterm, payment term, ports, ship mode and ship tolerance. Each line gets its style (this buyer's only), colour (the style's colours), unit, factory, factory price and ship date.
- Confirm (Draft only) needs a currency and a style and factory on every line. On a commission order it fixes the commission: a line's own basis first, then the order's, then the buyer's agreement for that line's style (style rule, category rule, whole agreement). A direct export order has no commission; its page shows the margin (buyer price less factory price).
- After confirmation every change, on the order page or on the old order form, is applied at once and kept as a revision with what changed and why; a second user approves it (`admin.ordermerch.approverevision`).
- Status moves: Confirmed > In production > Shipped > Closed; Cancelled from any open state with a reason. A closed or cancelled order takes no more deliveries, tasks or shares.
- Deliveries (by line or for the whole order) stay within the quantity plus the ship tolerance; the destination cannot be the loading port. A colour and size breakdown stays within its line.
- A T&A template lists tasks counted from the order date, the confirmation date or the first ex-factory date; "Make Plan" writes the order's tasks with their dates. A task done after its planned date needs a delay reason; the page marks late tasks.
- Commission shares split a confirmed order's commission to an agent (party type agent) or an employee, as a percent of the commission, per piece or a fixed amount, in the order currency and BDT; together they cannot pass the commission.
- A line with planned deliveries or a size breakdown cannot be removed on the order form, and a confirmed order, or one with deliveries, tasks or shares, cannot be deleted.

Products (his own screen) gained Item Type (required), Unit, HS Code and SKU.

New routes are not given to any role automatically: after `php artisan permission:sync`, give the new pages to roles in the role screen.
