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
| Sourcing & Production | rfqs (+ quotes, comparative statements), comparative_statements (approve, make PO), factory_pos (+ lines, steps), production_updates, nominations, material_bookings, factory_evaluations, compliance_audits |
| QC & Compliance | inspections (+ defects, CAPAs; Finish), lab_tests, capas, aql_plans (sampling guide), defect_codes |
| Inventory & Warehouse | grns (+ lines, bill matches; Post, Cancel), Stock on Hand, Stock Movements, stock_transfers (+ lines; Post), stocktakes / Stock Counts (+ lines; Fill, Post), reservations (Release), invoice_matches / Bill Matching, warehouses (old screen + Stock page), bins, lots |
| Export Documents & Customs | Export Desk, proforma_invoices (Print), sales_contracts (+ orders), shipments (+ lines, checklist, origin, instructions; Mark Shipped, Cancel, Fill Checklist), commercial_invoices (+ lines; Make Final, Print), packing_lists (+ cartons; Print), exp_forms, export_declarations / Bills of Export, coo_records / Certificates of Origin, shipping_instructions, permits |
| Logistics & Tracking | Shipment Tracking board, bookings (BKG-YYYY-NNNN), containers (ISO 6346 check), shipment_events / Tracking Events, freight_bills; "Logistics & Tracking" section on the shipment page |
| LC & Banking | LC Desk (with Banking Rules), lcs / Export LCs (+ orders, amendments, BTB LCs, invoices, documents, loans), btb_lcs (+ acceptances), lc_document_submissions / Documents to Bank (+ discrepancies), bank_facilities / Bank Limits (+ loans), export_loans / Packing Credit & EDF |
| Commission & Export Money | Commission Desk (with Commission Rules), commission_invoices (CMI-YYYY-NNNN, + lines), commission_receipts (CMR, + set against invoices), bill_submissions / Bills for Collection (BS), realizations / Export Money Received (RLZ, + shared out), factory_payables (FP); "Commission & Money" section on the order page; the commercial invoice page lists its bills and money |
| Claims & Notes | buyer_claims (CLM, + lines, recoveries, notes), claim_lines, factory_recoveries, credit_debit_notes (CN / DN) |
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

Sourcing & Production (design 7.6, Decisions Master D02, D04, D06, D08):

- An RFQ is for one style, usually on one confirmed order. Factories send quotes with price, currency (BDT value kept), lead days and validity. The RFQ page compares the quotes side by side and marks the lowest, the fastest, expired ones and the factory's latest evaluation grade.
- A comparative statement picks one quote of that RFQ with a reason (at least 10 characters); an expired quote or one from another RFQ is refused. Another user approves it (`admin.sourcing.approvestatement`); whoever made it cannot. Once approved, the RFQ, its quotes and the statement are locked.
- "Make factory PO" (`admin.sourcing.makepo`) writes a draft PO from the approved quote: the order's lines for that style with their open quantity, at the quote price, ship date from the lead days. A second press opens the same PO.
- A factory PO moves Draft > Issued > Closed, or Cancelled with a reason (`admin.sourcing.postage`). Only a draft can be changed or deleted; an empty PO cannot be issued; the order must be Confirmed or In production. Each PO line stays within the order line's quantity plus ship tolerance across all open POs; a cancelled PO frees its quantity. Totals and the BDT value are worked out by the system; the business model comes from the order (on a commission-only order the buyer pays the factory direct).
- Production updates (cutting, sewing, finishing, packing) need an issued or closed PO for that factory on the order, a date not in the future, defects not above the quantity, and each stage's total within the order quantity plus tolerance. The order page shows its POs and production progress by stage.
- Nominations stay within the line quantity; material bookings are for direct export orders and take materials only.
- New columns (migration `2026_12_16_000001_add_sourcing_workflow_columns`): comparative_statements approved_by/approved_at; factory_pos stage, issued_by, issued_at, rfq_quote_id.
- Generator: `list_columns` can now name system-filled columns, and a parent can lock its child lists (`children_locked`), which hides Add, Edit and Delete there.
- The old purchase screens are unchanged. The factory payable itself comes with Finance.

QC & Compliance (design 7.7, Decisions Master D14):

- An AQL plan has an inspection level (S-1 to S-4, I, II, III) and AQL values for critical, major and minor defects; only the standard AQL values are taken, and critical cannot be above major or major above minor. Its page shows the sampling for common lot sizes. Sample size and accept/reject numbers follow ISO 2859-1 single sampling, normal inspection (code letter from lot size and level, arrows resolved).
- An inspection (inline, pre-final or final) is for an order that is Confirmed or In production, at a factory with a PO on that order, optionally for one delivery. The lot cannot pass that delivery's (or the order's) quantity plus ship tolerance; the date cannot be in the future. The number (INS-YYYY-NNNN) and the sample size are worked out by the system.
- Defects (from the defect codes; severity from the code when left blank) are added while the inspection is open, once per code. "Finish Inspection" (`admin.quality.finishinspection`) counts critical, major and minor and fixes Passed or Failed against the plan; after that the inspection and its defects cannot be changed or deleted (remarks only).
- A failed inspection takes CAPAs (corrective action, at least 10 characters, responsible, due date not before the inspection). A new final inspection of the same lot needs every CAPA of the failed one written and closed; a lot that already passed final, or has one still open, is refused.
- Lab tests are for a style on the chosen open order, sent to a lab party; a result date is needed once there is a result, and a pending test cannot have one.
- The order page has a "QC & Lab Tests" section: its inspections, final inspection status by delivery (cleared to ship, failed, not inspected) and lab tests. Shipping is not blocked by QC yet; this only shows it.
- New party type: Inspection company (third-party inspectors such as QIMA); the inspection's third-party field lists inspection companies and labs.
- New columns (migration `2026_12_17_000001_add_qc_workflow_columns`): inspections remarks, finished_by, finished_at; capas root_cause; lab_tests report_no, remarks; users.type gets inspection.
- Generator: a parent can lock one child list at a time (`childLocked($child)`), and a record with `record_locked` hides its own Edit and Delete. A parent can also stop new rows in one list while saved rows stay editable (`childAddable($child)`, passed as `addable`).
- The old order checking models (order_checking_types, order_checking_reports) have no tables, routes or screens in this database; they are left as they are.

Inventory & Warehouse (design 7.8):

- Two kinds of stock. `stock_movements` is the physical stock in each warehouse, by product, lot and bin, written only by posting a GRN, a transfer or a count. Book stock and stock value in accounts still come from the old purchase and sale screens (product_stocks, the valuation report); nothing here posts to the ledger.
- A GRN (GRN-YYYY-NNNN) receives goods into a warehouse against a purchase, a material booking (direct export) or nothing (buyer-supplied goods, samples), not both. Each line must be the purchase line's or booking's product, and all GRNs that are not cancelled stay within what was bought or booked. Unit, colour and unit cost in BDT come from the purchase line or the booking when left blank. Warehouse and purchase are fixed once lines exist; a bin must be in that warehouse and a lot must be of that product.
- "Post to Stock" writes the goods in; the GRN is then fixed (remarks only) and cannot be deleted. "Cancel GRN" needs a reason (10+ characters) and takes the goods out again, only while they are still at that lot and bin, not reserved, and no supplier bill is matched to it.
- A stock transfer moves goods between two different warehouses; each line takes only what is at that lot and bin of the source, less other lines and less reserved stock. Posting writes an out and an in at the received average cost.
- A stock count (CNT-YYYY-NNNN) is filled from the system (one line per product, lot and bin held), then each counted qty is typed; extra lines can be added. Another user than the one who made the count posts it, every line must be counted, and the system qty is read again at posting so later moves are not adjusted twice. Each difference goes in or out of stock.
- A reservation holds free stock (on hand less other reservations) of a product in a warehouse for an order that is Confirmed or In production, until it is released; a released reservation is fixed. Reserved stock cannot be transferred or taken out by a GRN cancel. The order page shows the stock held for it.
- Bill matching puts a supplier bill (number, date, amount) against a posted GRN of the same purchase: one bill per GRN and one bill number per purchase. GRN value and the difference are worked out; within the tolerance (setting `inventory.match_tolerance`, default 1 BDT) it reads as matched, otherwise the GRN page warns before payment.
- Bins and lots with stock history cannot be deleted. The old warehouse screen gains Code (unique), Kind of store (office, sample room, trims, fabric, finished goods, other) and Branch, a Stock link to the warehouse page, and refuses deleting a warehouse that has bins or stock records (set it Inactive instead).
- New columns (migration `2026_12_18_000001_add_inventory_workflow_columns`): grns, stock_transfers, stocktakes stage, remarks, posted_by, posted_at; grns challan_no, cancel_reason; grn_lines color_id; stock_transfer_lines bin_id, to_bin_id; stocktake_lines lot_id, bin_id (counted_qty and difference may be blank until counted); reservations remarks, released_by; invoice_matches bill_on, grn_value, remarks.
- Generator: `optional_columns` lets a form leave a not-null column blank when the model fills it (a GRN line's unit cost and unit). New words: Stock Count(s), Bill Match(es).
- The stocks table still moves into warehouses and is dropped only in B10, which is not approved yet; the old Stocks, Product Stock and Warehouse screens keep working.

Export Documents, EXP & Customs (design 7.9, Decisions Master D07, D09):

- A shipment (SHP-YYYY-NNNN) is for one buyer, one business model and, when named, one factory. Its lines are confirmed order lines of that buyer (status Confirmed, In production or Shipped); across all shipments that are not cancelled a line ships no more than its quantity plus the ship tolerance. Buyer, model and factory are fixed once lines exist. Ports must differ, ETA is not before ETD, and the B/L or AWB number and date go together (date not in the future, not before ex-factory).
- "Mark Shipped" needs lines and the B/L number and date. After that the lines and the shipment are fixed except ETA, vessel, voyage and remarks. "Cancel Shipment" needs a reason (10+ characters) and is refused once an invoice is final or an EXP or bill of export is recorded; a cancelled shipment frees its quantity and takes no more papers (remarks only). Shipping does not change the order status, and QC does not block it (not approved).
- A commercial invoice (CI-YYYY-NNNN) takes its buyer from the shipment and is in the orders' currency, under an LC or a sales contract of that buyer (not both; a contract must still run on the invoice date). Its lines are lines on the shipment: price, description, HS code and unit come from the order line, and all invoices of the shipment stay within what it carries. "Make Final" fixes it (remarks only); a final invoice cannot be deleted.
- A packing list (PL-YYYY-NNNN) has carton ranges: carton numbers do not overlap, pieces per carton equal the size ratio (written S:2, M:4, L:4, XL:2), gross is not below net, size is L x W x H cm, and all cartons of the shipment stay within what it carries. Cartons, weights and CBM are added up by the system; the list is fixed once the shipment has left.
- An EXP form is made from one final invoice, at its full value and currency (D07). Its bank date is the B/L date plus 14 days (setting `export.exp_submit_days`) and the money-home date is the B/L date plus 4 months (setting `export.realization_months`); both move with the B/L date. In the buying-house model the factory is the exporter, so the EXP is tracking only. Its status: waiting for shipment, submit to bank by, due soon (setting `export.warn_days`, default 3), overdue, with the bank, money due, money overdue, money received (from realizations, which come with Finance).
- A bill of export (customs) has a unique number per customs station and a C&F agent; a certificate of origin is one of each kind per shipment; a shipping instruction needs a consignee of at least 10 characters. "Fill Checklist" adds the documents the bank needs: invoice, packing list, B/L, origin, EXP, bill of export, plus bill of exchange and beneficiary certificate on LC terms, insurance on CIF/CIP, inspection certificate when there is a final inspection. A document counts as ready when it is in the system or its ready date is typed.
- A proforma invoice (PI-YYYY-NNNN) is for a buyer's order that is not cancelled; currency, rate, incoterm, payment term and total come from the order. A sales contract (SC-YYYY-NNNN) has a value and tolerance (up to 10%); its orders are the buyer's, in its currency, each within the order's value, all within the contract value plus tolerance; buyer and currency are fixed once orders are on it.
- Permits (UD, UP, export permit, ERC, IRC, bond licence, EPB) are for a shipment, a sales contract or the company itself.
- PI, commercial invoice and packing list print in English (D09) as plain A4 pages with the company name and address.
- The Export Desk (`admin.commercial.desk`) lists EXP forms to hand to the bank, export money with the bank, permits that run out within 30 days and shipments still missing documents. The order page has a "Shipments & Export Papers" section: each line's qty shipped against what can ship, its shipments, invoices and EXP forms.
- New columns (migration `2026_12_19_000001_add_export_workflow_columns`): shipments stage, remarks, shipped_by, shipped_at, cancel_reason; commercial_invoices stage, remarks, finalized_by, finalized_at; proforma_invoices valid_until, remarks; sales_contracts, packing_lists, exp_forms remarks; doc_checklists remarks and one row per document type per shipment.
- The old warehouse packing screens stay as they are.

Logistics & Shipment Tracking (design 7.10):

- A booking (BKG-YYYY-NNNN) is made with a forwarder on a shipment that is not cancelled. The forwarder's booking reference is unique per forwarder, the booking date is not in the future, and the cargo cut-off is between the booking date and the ETD (the booking's ETD, or else the shipment's). Sea and sea-air bookings need a container type: FCL types (20GP, 40GP, 40HC, 45HC, 20RF, 40RF) need how many containers (1 to 50); LCL takes no count; air and road bookings take no container. A booking fills the forwarder, vessel and ETD of a draft shipment where these are still blank.
- A container is for a sea or sea-air shipment that is not cancelled. Its number is checked to ISO 6346 (4 letters ending in U, J or Z, 6 digits and the check digit) and is stored cleaned (MSKU1234565); the same container cannot be on one shipment twice. A seal number is required. The loaded volume cannot pass what the size holds (20GP 33.2, 40GP 67.7, 40HC 76.3, 45HC 86, 20RF 28.3, 40RF 67.9 CBM).
- Tracking events, in their order: cargo received, stuffed, gated in, export customs cleared, loaded, departed, transshipment, arrived, import cleared, delivered, plus delay/hold. Each milestone is logged once (transshipment and delay can repeat). Loading and everything after it needs the shipment marked shipped; stuffing is for container shipments only. Times cannot be in the future and keep the order of the milestones, so an arrival cannot be dated before the departure. Departure, transshipment and arrival need the place; a delay needs a note.
- The shipment's tracking state: Not booked, Booked, Shipped, In transit, Late (ETA passed with no arrival logged), Arrived (with days after the ETA), Cleared at destination, Delivered, Cancelled. The shipment page has a "Logistics & Tracking" section with the booking and cut-off, departure and arrival (actual against planned), containers booked and CBM loaded, freight in BDT and what is still to pay, and the event timeline.
- A freight bill is from a forwarder, C&F agent or transport company, for a freight or other charge (new charges: ocean/air freight, C&F agent charges, port and terminal, inland transport, B/L and documentation, other). The bill number is unique per vendor, the bill date is not in the future and the due date not before it; a BDT bill has rate 1; paid cannot pass the bill; the amount in BDT is worked out. Bills can go on a cancelled shipment (cancellation charges). A bill with money paid cannot be deleted, and a shipment with freight bills cannot be deleted. Postings to the ledger come with Finance (below).
- The Shipment Tracking board (`admin.logistics.tracking`) shows shipments waiting to ship (with cut-offs in the next 3 days), on the way, late and arriving in the next 7 days, and freight still to pay; late ones come first. Delivered shipments stay on it for 30 days.
- New columns (migration `2026_12_20_000001_add_logistics_columns`): bookings vessel, etd, remarks; freight_bills due_on, remarks; an index on containers.container_no; six cost heads in the freight group.
- The old transport screens stay as they are.

LC & Banking (design 7.11, D08):

- An export LC is our own (in our books, D08) or the factory's (tracking only). An LC transferred to the factory is always the factory's. Our own LC needs our bank account (lien); a factory LC names the beneficiary factory. The LC number is stored in capitals; the expiry is not before the last shipment date; tolerance is 0 to 10% (UCP 600 art. 30); usance days only for a usance LC; presentation days default to 21 (art. 14c, setting `lc.presentation_days`). Partial shipment and transshipment are allowed unless the LC says otherwise (art. 31a, 20c). Freight, insurance and commission inside the LC value give the net FOB.
- Orders on an LC are confirmed orders of that buyer, in the LC currency, each within the order value (across all LCs) and all within the LC amount plus tolerance.
- Amendments (numbered per LC) come after the issue date and change amount, last shipment or expiry. Once an amendment exists, those terms change only by amendment. An accepted amendment is part of the LC (art. 10) and is applied everywhere; only its description can change and only the latest one can be deleted. A lower amount cannot fall below the orders on the LC, what is drawn, or what the BTB LCs need.
- Bonded exporter (`lc.bonded_exporter`, LC Desk > Banking Rules, off on a fresh install): the company may or may not hold a bonded warehouse licence, so this one switch decides. On: BTB LCs and packing credit/EDF can be taken on our own LCs and contracts, and the LC page shows the BTB amount allowed. Off: those forms refuse new ones and the LC page hides the buttons and says why (English and Bangla); BTB LCs and loans already recorded stay editable but cannot move onto our own LC or contract; the factory's BTB LCs are tracked either way. The 75% and 270-day limits apply whenever a BTB is allowed.
- Back-to-back LCs: a BTB LC on a factory LC is tracking only. On our own LC or a sales contract it needs the setting `lc.bonded_exporter` (off by default; Bangladesh Bank allows BTB LCs only for bonded export-oriented units). All BTB LCs on one master LC stay within `lc.btb_max_pct` (default 75%) of the net FOB in BDT (contract value for a contract). Usance up to `lc.btb_max_usance_days` (default 270, BB FE circular of 13 Aug 2026). The BTB comes on or after the master LC or contract, and the master LC must not have expired.
- Supplier bills under a BTB LC (acceptances): bill number unique per BTB LC, accepted after the documents arrive, maturity = acceptance + usance days, all bills within the BTB amount. A paid or accepted bill stays. Bangladesh Bank: a BTB bill is paid at maturity even if the export money has not come; the desk shows what falls due.
- Documents to bank (DS-YYYY-NNNN): a final commercial invoice drawn under that LC whose shipment has left (B/L date), submitted on or after the B/L date; the bill is not more than the invoice. Late presentation is allowed but recorded as a discrepancy. Bank to reply by = submitted + 5 banking days (art. 14b, Friday and Saturday off). The system adds discrepancies it finds itself (shipped after the last shipment date, presented later than the presentation days, presented after expiry, drawings over the LC amount plus tolerance); these are marked resolved or waived, not deleted. Documents accepted by the bank stay.
- Bank limits (packing credit, EDF, BTB limit, FBP, OD, CC, LTR): sanctioned amount and validity. Packing credit and EDF loans (PC-YYYY-NNNN) need a PC or EDF limit that is active and valid, our own LC or a contract (needs bonded exporter), an LC not expired, and stay within the limit and the LC value in BDT. An adjusted loan stays.
- The LC page shows the LC position (open, expiring, expired, fully drawn) with amount after amendments, orders on it, drawn and BTB used against the allowed amount. The LC Desk (`admin.lc.desk`) shows LCs to watch (setting `lc.warn_days`, default 15), BTB bills to pay, documents with the bank, bank limits used, and the Banking Rules form (settings are recorded in the audit log).
- Postings to the ledger come with Finance (below).
- New columns (migration `2026_12_21_000001_add_lc_banking_columns`): lcs freight, insurance, commission, remarks (partial and transshipment now default to allowed); lc_amendments accepted_on; btb_acceptances bill_no; discrepancies kind, is_auto; remarks on btb_lcs, btb_acceptances, documents, bank_facilities, export_loans; five `lc.*` settings.

Commission, Export Money & Claims (design 7.12, Decisions Master D03, D04, D05):

- Commission is billed only on a confirmed buying-house (agency) order, on a shipment that has shipped and carries it, dated on or after the B/L date. The amount is the commission fixed on each order line at confirm (D03), for the pieces shipped; the currency, rate and agreement come from the order. One live invoice per order, shipment and payer. Due date = invoice date + `commission.due_days` (30).
- Who pays (D04): with the full payment through us (pass-through) the invoice is the buyer's and we keep our commission out of the export money; with commission only, the agreement says buyer or factory (a factory is billed only for its own lines).
- Income (D05): `commission.income_policy` = on receipt (default). The invoice is a memo of what is owed; income is the money when it comes, at that day's rate. At shipment (IFRS 15) can be chosen on the Commission Desk; then a different rate on receipt shows as an exchange difference. Agree the rule with the auditor.
- Money received (CMR) is from one payer in one currency, bank charges below the amount; it is set against that payer's open invoices in the same currency, never more than is open or than is left of the money. An invoice with money or a credit note on it cannot be deleted, cancelled (Inactive) or moved to another order, shipment or payer.
- Bills for collection (BS, no LC): a final invoice of shipped goods, sent to the bank on or after shipment, DP or DA (DA needs tenor days, up to 360), not more than the invoice.
- Export money (RLZ) comes against a final invoice of shipped goods; under an LC only after the documents are with the bank, on or after that date. Received plus short (written off, with a reason) is within what is still to come; it is linked to the bank submission by itself. The EXP form counts the shortfall as closed.
- Sharing out (our own export only: our LC, a contract, direct export or a pass-through order): ERQ, BTB bill, packing credit/EDF, margin, factory, our commission, exchange difference, own account; never more than is left after bank charges. A BTB bill or loan must be under this export's LC or contract and still owed; amounts are compared in the debt's currency (a BDT loan at the money's rate). A BTB bill paid in full this way is marked paid on the money's date, and unpaid again if the share is removed. ERQ and bank deductions are entered as the bank advises; nothing is hard-coded.
- Factory payable (FP, pass-through only): the factory's price of what has shipped, less what is already payable; paid direct, from export money, by a debit note or by a claim deduction. It cannot drop below what is settled.
- Buyer claims (CLM) are on shipped goods of that buyer's order. Open > Agreed (agreed amount, factory share + our share = agreed, buyer gives up the rest) > Settled; or Rejected (not once money is recovered or credited). Claim lines are within the pieces shipped and the claim. Recovery from the factory is only after agreement and within its share; "deducted from factory payment" needs that much still owed to the factory on the order. Credit notes (CN) go to the buyer for an agreed claim or lower a commission invoice; debit notes (DN) lower a factory payable; a note on its own needs its currency.
- The Commission Desk (`admin.income.desk`) shows commission to collect with ageing, shipped goods not yet billed, export money to come by EXP due date, money not yet shared out, what we owe factories, open claims and the Commission Rules. The order page has a "Commission & Money" section.
- Postings to the ledger come with Finance (below).
- New columns (migration `2026_12_22_000001_add_commission_realization_columns`): commission_invoices remarks; commission_receipts bank_ref, remarks; bill_submissions payment_mode, tenor_days, remarks; realizations short_reason, remarks; realization_distributions commission_invoice_id, factory_payable_id, btb_acceptance_id, export_loan_id, remarks; factory_payables code, paid_on, remarks; buyer_claims stage, settled_on, description; credit_debit_notes issued_on and its record links; settings commission.income_policy, commission.due_days, realization.warn_days.
- The generator now fills a create form from the link that opened it (for example `?head=commission&amount=220`).

Finance & Accounting (design 7.13, Decisions Master D04, D05, D06, D08):

- The export side now posts to the existing journal (the old accounts GL, ledgers, cheques and bank reconciliation are kept and still work). Each record posts one entry the moment it is saved, changed or deleted, through posting rules: commercial invoice made final, factory payable and its direct payment, commission invoice (only when income is at shipment), commission money received, export money received with bank charges, short money and the exchange difference against the invoice rate, each share of the export money (factory, BTB bill, packing credit, margin, ERQ, AIT, commission kept), credit and debit notes, claim recovery, freight bills and their payment, BTB bills accepted and paid under our own BTB LC (D08: a factory's LC is tracking only), packing credit/EDF received, and month-end revaluation.
- Posting rules (`admin.postingrule`): for each event, which ledger is debited and credited, per kind of business (buying-house commission or direct export) and, for the buying house, per money path (D04). The most specific rule wins. A side left blank takes the bank account, the settled ledger or the target the record names. A rule needs a postable ledger (not a group heading), the two sides differ, one rule per event and kind; a direct-export rule keeps money path Any. A fresh install gets 34 rules and the ledgers they need (1121 Export Bills Receivable, 1122 Commission Receivable, 2111 Factory Payable, 2112 BTB Bills Payable, 2113 Freight Payable, 2116 Buyer Money Held for Factories, 2190 Packing Credit & EDF Loans, 4110 Export Sales, 4350 Exchange Gain, 4400 Commission Income, 5110 Materials Bought for Export, 6470 Buyer Claims Borne, 6475 Export Money Short, 6480 Freight, 6490 Bank Charges on Export, 7200 Exchange Loss); bank accounts are linked to their own ledgers. Check the rules with the auditor once.
- Income (D05): with income on receipt (default) a commission invoice posts nothing and income is booked when the money comes; at shipment (IFRS 15) the invoice books a receivable and income. Changing the setting on the Commission Desk restates the entries.
- How orders reach the books (`finance.order_sales`): export flow (default) means an order posts nothing itself; final commercial invoices and commission do. "Old way" keeps the old behaviour of each order posting BDT sales when saved. Changing it restates the order entries.
- Nothing half-posts: a record that cannot post (no rule, no bank account, a closed year, a locked month) is listed on the Finance Desk with what is needed. Post Again restates every export entry after a rule or setting change.
- Foreign amounts: journal lines carry the currency, the foreign amount, the rate and the order (D06). Month-end revaluation (`admin.fxrevaluation`, IAS 21, setting `finance.fx_revaluation`): a USD (or other) asset or liability balance at the rate entered, against what the books carry; the gain or loss posts and reverses on the 1st of the next month. One per ledger, currency and month, not in the future, not before a later one, not for the base currency or a ledger with no balance.
- Month locks (`admin.periodlock`): a locked month takes no new, changed or deleted entry from any screen; who locked it and when is kept. Only a month that has started, inside an open financial year, once.
- Bank statement lines (`admin.bankstatementline`) on the old reconciliation page: each line of the bank's statement (money in or out, not both, not after the statement date) is matched to one journal line on that account's ledger, by hand or automatically within `finance.match_days` (5) days. A foreign account is matched on the foreign amount. Export postings not on the statement yet are listed. A closed reconciliation cannot change.
- Paying a freight bill, a factory payable or a claim recovery in cash now needs the paid date and the bank account, and the account must hold the bill's currency.
- Tax rates: no two periods of the same tax overlap; the rate is 0 to 100; the ledger must be postable and not income.
- Post costing and order profit (S49): planned costs come from the order's cost sheets (one line per cost head, cost x quantity); actual costs are entered by hand, in the order currency, with the amount in BDT worked out. Enter only costs the books do not carry for that order, so nothing counts twice. The order page has an "Order Profit" section and `admin.finance.orderprofit` lists confirmed orders: earned in the books (income, exchange differences, claims, short money, charges and freight posted with the order) less actual cost. Plans come from the cost sheet only for a direct export: on a buying-house order the cost sheet holds the factory's price, not our cost.
- Bank and cash ledgers made for accounts now take codes 1111 to 1119 and then 111001, 111002 and so on, so a tenth account no longer runs into 1120 (Accounts Receivable).
- A posting rule that is soft-deleted no longer blocks making the same rule again (`unique_clears_deleted` in config/crud.php, read by the generator).
- The Finance Desk (`admin.finance.desk`) shows export bills receivable, factories to pay, money owed to banks, records not in the books, the months with their locks, foreign balances to revalue, the latest postings, the books balance check, the export income and costs of the year (also added to the Profit & Loss report) and the settings (kept in the audit log).
- New columns (migration `2026_12_23_000001_finance_postings`): fx_revaluations fc_balance, book_balance, revalued_balance, remarks; factory_payables and factory_recoveries account_id; freight_bills paid_on, account_id; remarks on period_locks and post_costings; three `finance.*` settings.

Budget & Treasury (design 7.14):

- Budgets (`admin.budget`) are made for an open financial year, for the whole company, a branch, or a department (cost center); a department must belong to the branch. Each new budget of the same year and scope gets the next version number (a deleted draft keeps its number). A budget starts as a Draft.
- The budget page holds the monthly grid: one row per income or expense ledger that takes postings, one amount per month (0 or more, in BDT). A yearly amount can be spread over the months; a ledger can be added with a yearly amount; a row of zeros is dropped. "Fill from Actuals" copies another year's actuals for the same scope, month by month, changed by a percentage (-100 to 1000).
- Approval is by a second user (the maker cannot approve), only with at least one line, an Active budget and an open year. Approving a version supersedes the earlier approved version of the same scope. An approved or superseded budget cannot be changed or deleted; "Copy as New Version" makes a new draft with the same lines.
- Budget vs Actual: on each budget page up to a chosen month, and on `admin.budgetdesk.report` for all approved budgets of a year (used %, over-budget lines). Actuals come from posted journal lines: expense = debit less credit, income = credit less debit, filtered by the entry's branch and the line's department.
- Expenses (the old admin expense form) now take a Branch and a Department; the department must belong to the branch and fills the branch when it is left blank; a ledger marked "cost center required" needs one. The expense's journal entry carries the branch and its cost line the department. Payroll cost lines carry the employee's department and branch when set.
- Budget control (`budget.control`, set on the Treasury Desk): off, warn (default: the expense is saved with a warning) or block (an expense that takes an approved budget's ledger over its budget to the end of that month is refused). On an edit the expense's own posting is not counted twice.
- Cash forecast lines (`admin.cashforecast`): money in or out expected on a date (from a year back to two years ahead), in any currency at its rate (BDT at 1), with a chance of 1 to 100%; an account, if named, must hold that currency; a settled line (settled date not in the future) leaves the forecast.
- The Treasury Desk (`admin.treasury.desk`) shows cash and bank balances from the books (foreign accounts at today's rate), a weekly forecast for `treasury.weeks` weeks (13; 4 to 26) plus a "late" row, items due in the next 4 weeks, and the settings. Money in and out come from open commission invoices, export bills to come (expected `treasury.export_days` (60) days after the B/L date, not after the EXP due date), factory payables, BTB bills to pay at maturity, packing credit/EDF to repay, freight bills, and the forecast lines (weighted by chance, at their own rate). A week whose closing balance is below `treasury.min_cash` shows red.
- New columns (migration `2026_12_24_000001_budget_treasury`): budgets stage, approved_by, approved_at, remarks; cash_forecasts description, settled_on, remarks; four `budget.*`/`treasury.*` settings. The journal keeps the branch on an entry and the department on a line, and a change of either restates the entry.
- The manual journal and the employee form gained the department in the HR & Admin step below.

HR & Admin (design 7.15), built on the existing employees, payroll, PF, leave, holidays, fixed assets and admin screens, which keep working:

- The HR & Admin Desk (`admin.hrdesk.index`, first item of the "HR & Admin" menu) shows open job posts with their applicants by stage, interviews and offers, office trips waiting for approval or settlement, assets with people (people no longer active shown in red), vehicle papers and asset services falling due within `hr.alert_days` (30; 1 to 365) days, the coming holidays with a form that adds a year of weekly offs (one or two weekdays; existing dates are skipped), the count of performance reviews by stage, and the settings with English and Bangla help (changes kept in the audit log).
- Job posts (`admin.jobpost`, code JP-YYYY-0001): a designation tied to a department must match the post's department; vacancies 1 or more; closing not before opening; salary to not below from; a post is Open, On hold, Closed (with a reason) or Filled; a post with applicants cannot be deleted. It turns Filled when as many applicants are hired as there are vacancies, and a filled or closed post takes no new applicant.
- Applicants (`admin.applicant`): a mobile number is required (digits with an optional +), email optional and kept in lower case, the same phone or email cannot apply twice to one post, not dated in the future. Stages applied, shortlisted, interview (needs a time), offered (needs a salary), rejected (needs a reason), withdrawn; Hired is set only by hiring. The CV (pdf, doc, docx, up to 5 MB) is kept outside public/ and opens only for a signed-in user. Hire (only from Offered) asks for a new employee ID, the joining date and the salary, makes the employee from the application (name, mobile, email, department, designation, budget department) and opens the new employee page; a hired application cannot change or be deleted.
- Performance reviews (`admin.performancereview`): period as 2026, 2026-H1 or 2026-Q2, one per employee per period; the reviewer is another active employee; score 0 to 100 sets the rating; a second user (not the maker) finalises it, and a final review cannot change or be deleted. Reviews are optional.
- Holidays (`admin.holiday`): one per date (a deleted one can be added again); types public, company, weekly. With `hr.leave_skip_holidays` on (default), a leave application counts only days that are not on the holiday list, a leave made only of holidays is refused, and on approval those days are marked Holiday (or Weekend for a weekly off) in attendance, not Leave. Turned off, every day counts as before.
- Assets (the old fixed asset screen) gained a Code (AST-00001 when left blank, letters, digits and dashes, unique), Category, Branch, Department and Location; the department must belong to the branch and fills it. The quantity cannot go below what people hold, and an asset held by anyone cannot be deleted. The asset page shows who holds it, the handover history and the repairs.
- Asset handovers (`admin.assetcustody`): to an active employee, not more than the asset has free, not before the asset was bought or in the future; Take Back records the date (not before it was given), the condition and a note, once; a returned handover cannot change. "Who Holds Which Asset" (`admin.hrdesk.custody`) lists every asset still out, by person, with value and days held, filters by person, branch, department and budget department, and can be printed.
- Asset repairs and services (`admin.assetmaintenance`): done by a service provider, supplier or transport party (new party type "Service provider"); not in the future; cost 0 or more; the next service due date after this one shows on the desk when it comes near.
- Vehicles (`admin.vehicle`): registration number unique, model, fuel, branch, the fixed asset it is, the driver (an employee) and four papers (fitness, tax token, insurance, route permit) with expiry dates; the vehicle page shows days left on each.
- Office travel (`admin.travelrequest`, code TR-YYYY-0001): no overlapping trip for the same person or the same vehicle, not during the person's approved leave; an office vehicle trip needs a vehicle whose papers are valid for the whole trip; the advance is not more than the expected cost. A second user approves or rejects (with a reason); the maker can cancel with a reason; an approved trip cannot change or be deleted. After the return date it is settled with the actual cost, which shows what is still to pay the employee or to get back. The trip makes no ledger posting: the advance and the cost go through the old Salary Advance and Expense screens.
- The employee form gained a Designation list (the title fills from it; a designation tied to a department must match the chosen department), Branch and Budget Department (cost center). The budget department comes from the department when left blank, must belong to the branch, and fills the branch. The employee page shows them, the assets held, trips, reviews and the application the person was hired from, with a warning to take assets back from someone who is no longer active.
- Manual journal entries gained a Branch and a Department per line: a department must belong to the branch, a ledger marked "cost center required" needs one, and with no branch chosen the branch comes from the lines' departments when they share one. Budget vs Actual counts these lines.
- New columns (migration `2026_12_25_000001_hr_admin`): job_posts code, employment_type, location, opens_on, salary_from, salary_to, description, stage, closed_reason; applicants applied_on, source, current_company, experience_years, expected_salary, interview_at, interview_score, offered_salary, joining_on, rejection_reason, employee_id, remarks; performance_reviews reviewed_on, rating, strengths, improvements, goals, stage, finalised_at; asset_custodies qty, purpose, condition_out, condition_in, return_note; asset_maintenances type, work_done, invoice_no, expense_id, remarks; travel_requests code, destination, travel_mode, vehicle_id, estimated_cost, stage, approved_by, approved_at, reject_reason, actual_cost, settled_on, remarks; vehicles fuel_type, branch_id, asset_id, insurance and route permit expiry, remarks; holidays remarks; party type `service`; two `hr.*` settings. The asset, employee and journal fields above use columns the earlier batches already made.

Dashboard, security & integration (design 7.16), built beside the old dashboard, password page, audit log and login history, which keep working:

- The Management Dashboard (`admin.board.index`, first item under Dashboard) has four tabs, each shown only to users who may open the desks behind it: Management (orders confirmed, open orders, goods shipped, shipments due in 14 days and late, money to receive and overdue, money received, cash and bank now, KPI targets against actuals with progress, a 12-month chart of orders and shipments in taka, this month's dates, the top buyers of the year), Merchandising (late T&A tasks, open CAPAs, orders by status, samples due), Commercial (EXP forms to submit, documents at the bank, active LCs, BTB bills falling due) and Accounts (cash and bank positions, the approved budget used, links to the desks). It filters by month (YYYY-MM) and branch. `dashboard.home` (classic by default) decides which dashboard opens after sign-in; with "management" the old dashboard still opens with `?classic=1` and for anyone without the board permission.
- KPI targets (`admin.kpitarget`): seven KPIs (orders confirmed in BDT and in number, goods shipped, shipments on time %, final inspections passed %, commission received, export money received), a period written as 2027, 2027-Q1 or 2027-01, one target per KPI, period and branch; the target is 0 or more, a percentage at most 100, an order count a whole number; company-wide KPIs take no branch.
- Report emails (`admin.reportschedule`): five reports (management summary, shipments due and late, money to receive, LCs/BTB bills/EXP forms, late merchandising work) sent daily, weekly (a weekday) or monthly (day 1 to 28) at HH:MM to up to 20 addresses. Preview Email shows it; Send Now sends an active one (at most 3 a minute). `php artisan erp:send-reports` sends what is due, once per period; each address sent to is a row in the integration log, and the schedule keeps the last result and error. Mail goes through the site's own mail settings.
- Saved views (`admin.savedview`): on the Management Dashboard, Order Board, Budget vs Actual, Who Holds Which Asset, Audit Log, Login History and Integration Log, "Save This View" keeps the page's filters under a name (only filter fields; never a page number or token), private or shared. A private view opens only for its owner; only the owner (or the super admin) can rename, share or delete it.
- CSV imports (`admin.dataimport`): parties, exchange rates, HS codes, colours, sizes and ports from a CSV file (up to 2 MB and 2,000 rows; a template with the right columns can be downloaded). Every row is checked first (required columns, codes not already in the system, country/currency/unit names in their lists, a rate date at most a week ahead, the same item twice in the file); the preview shows the first 50 rows and each problem by row. Import saves all rows together or none, and only once; an imported file cannot be deleted. Imports are in the audit log and the integration log.
- Backups (`admin.backup`): Run Backup Now writes the whole database as a gzip SQL file under storage/app/backups/erp (outside public/), checks that it is complete, keeps its SHA-256, and keeps the newest `backup.keep` (14) files. `backup.auto` (on) and `backup.time` (02:00) make one each night through `php artisan erp:backup --if-due`. Download checks the checksum and is kept in the audit log. A backup restores into an empty database with `gunzip -c file.sql.gz | mysql dbname`. There is no copy to another server yet; download one regularly and keep it elsewhere. The old `db:backup` job at 13:00 in app/Console/Kernel.php is left as it was.
- The scheduler needs one cron line on cPanel: `* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1`.
- Integration log (`admin.integrationlog`): every email sent and every import, with the result or error; filters by service, direction and failed only. Read only.
- Security Desk (`admin.security.desk`, first under System): password rules (`security.pw_min` 10, 8 to 64; capital and small letters; a symbol; expiry in days, 0 = never; old passwords not to reuse, 0 = off, up to 24), sign-out after idle minutes (0 = the server's session time), two-step sign-in off (default), optional or required for chosen roles. It lists users with their two-step state and open sign-ins, the open sign-ins with browser and IP (End), and failed sign-ins in the last 7 days. A manager can sign a user out everywhere and reset a user's two-step sign-in (lost phone); not for themselves, and the super admin only by the super admin. Settings changes and these acts are in the audit log.
- My Security (`admin.mysecurity.index`, in the top menu for every user): password status, two-step sign-in set-up (the key is typed into any authenticator app; the 6-digit code confirms it; 8 recovery codes shown once, each usable once; new codes; turn off with the password unless required), the user's open sign-ins (end one, or all others) and the last 20 sign-in events.
- Signing in with two-step on: after the right password the code page asks for the app's code or a recovery code; a code works once; 5 wrong codes start the sign-in again with a 15-minute wait. A user whose role requires it and who has not set it up is sent to My Security on every click until it is done; a user whose password is older than the expiry is sent to the password page.
- Changing a password (own page, staff page, reset by email) follows the rules and the history; it ends the user's other sign-ins. Each sign-in is kept in `admin_sessions`; an ended one signs out on that browser's next click.
- New columns and tables (migration `2026_12_26_000001_dashboard_security`): report_schedules name, send_at, weekday, month_day, last_result, last_error; admins password_changed_at; tables admin_password_histories and admin_sessions; user_mfa last_step; data_imports original_name, stage, imported_at; backup_logs stage, checksum, error, run_by (size_mb now with decimals); a kpi_targets index; the `dashboard.home`, `security.*` and `backup.*` settings. The password messages in resources/lang/en/validation.php were brought up to Laravel's current form.

Products (his own screen) gained Item Type (required), Unit, HS Code and SKU.

New routes are not given to any role automatically: after `php artisan permission:sync`, give the new pages to roles in the role screen.

## Old pages on Look A, and their validation (Dec 14)

- The 285 older admin pages (the ones that came with the project) now sit inside the same `erp-crud` wrapper as the generated
  screens and load `erp-crud.css`. Their page header has the Look A icon and title, with the buttons on the right.
  Forms, field names, routes and scripts are unchanged.
- Left with the wrapper only, on purpose: the classic home dashboard (not touched at all), the website/system settings pages
  (site builder, settings, notification templates, languages, subscribers, website leads and analytics, support tickets, roles)
  and the detail pages that already have their own panel layout (supplier/customer detail and statement, employee and product detail).
- Validation: every admin add form refuses an empty save. On older forms the failed fields are now marked on the form with the
  message under them (`partials/notify`), not only in the corner message. Old master lists (countries, payment methods,
  salary types, product categories and brands, stocks, cash advance accounts, module types, expense categories) refuse a name
  that is already in use. Expense item lines check quantity and amount are numbers.

## Sidebar by workflow, and the owner's overview (Dec 15)

**Sidebar** (`resources/views/admin/partials/sidenav.blade.php`) now follows the order the
work happens: Home, Buyers & Sales, Product & Costing, Orders, Sourcing & Production, Quality,
Shipment, LC & Bank, Money In, Warehouse & Purchase, Accounts & Finance, People, Reports,
Setup, Administration, Website.

- Old screens sit in their section next to the new ones (customers and suppliers under
  Buyers & Sales, old products under Product & Costing, sale orders under Orders, purchases
  and the old warehouse & stock under Warehouse & Purchase, and so on).
- Generated menus come from `resources/menus/erp_crud_menu.php` through
  `partials/sidenav_crud`, picked by group label:
  `@include('admin.partials.sidenav_crud', ['only' => ['LC & Banking']])`.
  `['setup' => true]` draws Setup: "Company Setup" (the ERP Setup group) and
  "Lists Used in Forms" (colours, sizes, sample types, cost heads, delay reasons, T&A
  templates, AQL plans, defect codes, tax rates, asset categories, posting rules,
  designations), moved out of their own groups.
- Child records have no menu of their own; they open from the parent page: party contacts,
  addresses and bank accounts, RFQ quotes, factory PO lines, claim lines. The generated
  Warehouses link is also skipped because the old Warehouse & Stock menu has it.
- A box at the top filters the menu as you type (Enter opens the first match, Esc clears).
- Checked: every link the old sidebar and the generated menus gave (246) is still there,
  apart from the child records above. No page removed, no permission changed.

**Overview tab** (`admin.board.index`, first tab, `partials/owner.blade.php`,
`Board::owner()`), for the month and branch chosen, in BDT:

- Money in this month (export money + commission), money to receive (overdue part), to pay
  in 30 days (BTB bills + factory payables, past-due included), cash and bank now.
- Order book (open), orders confirmed, shipments due in 14 days, late shipments.
- Needs attention, each line linking to its list: late shipments, EXP forms late or due,
  export money overdue, LCs near expiry or last shipment date, BTB bills within 7 days,
  overdue commission invoices, bank documents with open discrepancies, CAPAs, budget lines
  over budget. Only lines with a count show.
- Money in and out for 12 months from the bank and cash books (transfers between our own
  accounts left out) with commission received as a line; top buyers this year; factories
  shipping on time (12 months; due date = delivery ETD, else the order line's ship date);
  spending against budget.

`dashboard.home` now defaults to `management`, so after sign-in a user who may open the
board lands on the Overview; others keep the old dashboard. A saved choice in Settings still
wins, and `?classic=1` (the "Old Dashboard" button) shows the old one.
