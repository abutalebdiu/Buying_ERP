# Demo data (15 Oct – 15 Dec 2026)

A believable two months of a Dhaka buying house: 7 buyers, 6 factories, 24 styles, **20 buyer orders** and everything
that hangs on them. "Today" in the story is **15 Dec 2026**. All names are made up.

```
php artisan db:seed --class=DemoDataSeeder          # on a database that has none of it
```

Restore points (made before seeding, in `storage/app/backups/pre-demo/`, not in git):
`baseline_before_demo_data.sql` (nothing seeded) · `after_stage5.sql` (Master → Account done) · `after_stage9.sql` (everything up to CrmSystemSeeder) · `after_stage11.sql` (all 11 stages, the finished demo; 4.4 MB).

## Stages (each is a class in this folder, run in this order by `DemoDataSeeder::STAGES`)

| Stage | Class | Owns |
|---|---|---|
| 1 | MasterSeeder | branches, cost centres, currencies + daily rates, ports, seasons, incoterms, units, payment terms, HS codes, sizes, colours, sample types, departments, designations, 15 employees, 6 staff sign-ins, T&A templates, delay reasons |
| 2 | PartySeeder | buyers, factories (bonded), material suppliers, forwarders, C&F, banks, labs, inspection companies, agent, transport, hotel; contacts, addresses, bank accounts, brands, certificates |
| 3 | MerchSeeder | products, styles + colours, tech packs, BOMs, samples, lab dips, trims approvals, commission agreements/rules, cost heads, inquiries, cost sheets, price offers |
| 4 | OrderSeeder | the 20 orders: lines, size breakdowns, deliveries, commission fixed at confirmation, T&A plan + actuals, revisions, commission shares |
| 5 | AccountSeeder | cash / bank / mobile accounts with opening balances |
| 6 | SourcingQcSeeder | factory evaluations, audits, nominations, RFQs, factory POs, material bookings, production updates, AQL/inspections/CAPA/lab tests, GRN, lots, stock |
| 7 | ExportLcSeeder | proforma invoices, sales contracts, shipments, commercial invoices, packing lists, COO, EXP, bookings, freight bills, LCs, BTB, packing credit |
| 8 | HrPayrollSeeder | holidays, attendance, leave, payroll Oct + Nov (paid), advances, loans, PF, OT, conveyance, reviews, jobs, travel, vehicles, assets + depreciation |
| 9 | CrmSystemSeeder | communications, opportunities, visits, website leads, KPI, approvals engine, notifications, tickets, reminders, attachments, logs |
| 10 | IncomeClaimsSeeder | commission invoices + receipts, bill submissions, realizations + distributions, factory payables, buyer claims, credit/debit notes, factory recoveries, post-costing |
| 11 | FinanceSeeder | office expenses + payments, cheques, bank deposits / withdrawals / transfers, budgets, cash forecast, bank statements + reconciliation, FX revaluation, period locks |

`Story.php` is the one place that lists products, styles and the 20 orders. **Read it before writing a stage.**

## The 20 orders (ids follow order date, not the O-number: the oid is `ORD-<BUYER>-2026-<id>`)

| Status | Orders | Meaning today (15 Dec) |
|---|---|---|
| Closed (3) | O01 O02 O03 | shipped 16–22 Nov, export money and commission received |
| Shipped (3) | O04 O05 O06 | shipped 28 Nov – 8 Dec, documents with the bank, money not (all) in |
| In production (6) | O07–O12 | factory working, materials in, inspections running, ex-factory 20 Dec – 8 Jan |
| Confirmed (4) | O13–O16 | confirmed, factory nominated, materials being booked, ex-factory 20 Jan – 5 Feb |
| Draft (3) | O17 O18 O19 | entered this week |
| Cancelled (1) | O20 | confirmed 14 Nov, buyer cancelled 30 Nov |

`Story::ORDERS[key]` has `date`, `conf` (confirmed), `ex` (planned ex-factory), `ship` (real ship date, shipped/closed only),
`buyer` (short name), `po`, currency, `model` (agency | direct), `path` (pass_through | commission_only), payment term, destination port.
Find an order in the database by `orders.po_number` (unique in the story).

## Rules for a stage

1. **Extend the story, never contradict it.** Read orders, lines, deliveries, T&A tasks from the database; the dates
   you create must agree with them (a shipment cannot sail before its ex-factory date; a closed order has every
   document; a draft order has none).
2. **Use the Eloquent models** (not `DB::table`) for anything that posts money or a journal or that has hooks
   (payments, commission invoices, receipts, realizations, factory payables, BTB, freight bills, expenses, salary…).
   The model events post the journal and the cash book exactly as the screens do, and they enforce the rules: debits
   equal credits, no money out of an account that does not hold it, no entries in a closed year / locked month.
   Plain `DB::table` / `Demo::put()` is fine for pure lists and link rows.
3. **Look at `app/Http/Requests/Admin/<Module>/*Request.php`** for each table: they list the allowed values of every
   status / type / enum column, which are not in the migrations. Look at the controller's `store()` for what else it
   sets (numbers, totals, workflow columns). Do the same things in the seeder.
4. Wrap the stage in `DB::transaction()` so a failure leaves nothing half-done. Start with `Demo::boot()` (signs in as
   admin 1 so `entry_id`, audit and approval hooks work, turns the audit trail on for the console).
5. `Demo::at('2026-11-20 10:30:00', fn () => ...)` makes `now()` that moment, so `created_at` follows the story.
   Events never happen after **2026-12-15**; planned / due / expiry dates may be in the future.
6. A second person approves what the first one made (separation of duties): maker = a different admin from approver.
   Admins: 1 admin, karim (MD), farhana (GM merchandising), sabbir (sourcing), jahangir (QC), shamima (commercial), rubel (accounts).
   Employees: `employees.emp_id` EMP-001 … EMP-015 (see MasterSeeder).
7. Use `Story` / database values for money: factory price and buyer price per piece are in `order_details`;
   currency and rate are on the order. Keep the arithmetic honest (totals = lines, tax/commission follow the order).
8. Make the data look lived-in: mostly on time, a few late, one or two problems (failed inspection, discrepancy,
   short shipment, claim) with their follow-up, a few records still open, not everything perfect.
9. Names, addresses, numbers are fictional. Do not use real company names.

## Working on a copy

Never run an experiment on `buying_house_erp_db`. Work on a clone:

```
export DB_DATABASE=bh_demo_x            # a clone made from after_stage9.sql (or the stage dump the brief names)
php artisan db:seed --class='Database\Seeders\Demo\YourSeeder'
# start over:
/f/xampp/mysql/bin/mariadb.exe -uroot -e "DROP DATABASE bh_demo_x; CREATE DATABASE bh_demo_x CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
/f/xampp/mysql/bin/mariadb.exe -uroot bh_demo_x < storage/app/backups/pre-demo/after_stage9.sql    # takes about 1-2 minutes
```

PSR-4 autoload finds new classes without `composer dump-autoload` (which takes minutes here: do not run it).
Tinker-free checks: write a small PHP script that boots the app (`require vendor/autoload.php; bootstrap/app.php`) and queries.
