# Buying House ERP: ডাটাবেস ডিজাইন

# ১. সারাংশ

> **বর্তমান ১২৬টি টেবিলের মধ্যে ৩০টি বদলাবে, ২টি পরে বাদ যাবে, ৯৪টি যেমন আছে থাকবে। নতুন টেবিল ১৫৬টি।** সার্ভারে না থাকা পুরনো ১৪টি টেবিল আর বানানো হবে না; তাদের কাজ নতুন টেবিলে যাবে। সব শেষে মোট টেবিল হবে প্রায় ২৮০টি।

| বিষয় | সংখ্যা ও বিবরণ |
|---|---|
| বর্তমান ডাটাবেস | buying_erp_fresh.sql: ১২৬টি টেবিল, শুধু সেটআপের ডাটা |
| বদলাবে | ৩০টি টেবিল: কারেন্সি, ব্রাঞ্চ, ব্যবসার মডেল, ফরেন কী, ভুল টাইপ ঠিক করা |
| বাদ যাবে | ২টি (stocks, office_commissions), নতুন ব্যবস্থা চালুর পরে |
| যেমন আছে | ৯৪টি (HR, বেতন, ওয়েবসাইট, নোটিফিকেশন, সাপোর্ট ইত্যাদি) |
| নতুন টেবিল | ১৫৬টি, ১৬টি মডিউলে |
| সার্ভারে না থাকা ১৪টি পুরনো টেবিল | আবার বানানো হবে না; তাদের মাইগ্রেশন ফাইল ও পুরনো কোড সরানো হবে (৬ নং অংশ) |
| মাইগ্রেশন | ১১টি ব্যাচে (B0 থেকে B10), চালানোর ক্রম ৯ নং অংশে |
| CRUD জেনারেটর | ibex/crud-generator, নিজেদের Bootstrap স্টাব দিয়ে (১০ নং অংশ) |
| অবস্থা | প্রস্তাব। আপনার অনুমোদনের পরই মাইগ্রেশন লেখা শুরু হবে; রিপোতে এখনো কিছু বদলানো হয়নি। |

আগের Docs QC Audit-এ বদলানোর টেবিল ২২টি আর নতুন টেবিল প্রায় ১২০টি ধরা হয়েছিল। এখন প্রতিটা টেবিলের কলাম পর্যন্ত নকশা করায় সংখ্যা বেড়েছে: লেনদেনের আরও কিছু টেবিলে কারেন্সি লাগে, আর লাইন টেবিল (যেমন কার্টন, স্টক ট্রান্সফারের লাইন) আলাদা গোনা হয়েছে।

# ২. কী দেখে এই ডিজাইন

| উৎস | কী নেওয়া হয়েছে |
|---|---|
| database/DB/buying_erp_fresh.sql (main, 20b1527) | বর্তমান টেবিল, কলাম, টাইপ, ইনডেক্স; এটাই শুরুর অবস্থা |
| database/migrations (১৯২টি ফাইল) | কোন টেবিল কোডে আছে কিন্তু সার্ভারে নেই |
| app/Models, কন্ট্রোলার, PostsToLedger | কোন টেবিল কোথায় ব্যবহার হয়, জার্নাল কীভাবে পোস্ট হয় |
| Decisions Master ১.১ | D01 থেকে D14, প্রতিটার টেবিলে প্রভাব নিচে |
| Execution Plan ১.০, Docs QC Audit, SRS v1.0 | মডিউল তালিকা আর প্রতিটা ধাপের টেবিলের নাম |

## সিদ্ধান্তগুলো টেবিলে যেভাবে এসেছে

| সিদ্ধান্ত | ডাটাবেসে প্রভাব |
|---|---|
| D01 এক কোম্পানি | কোথাও company_id নেই; branch_id আর cost_center_id আছে |
| D02 দুই মডেল | orders, quotations, cost_sheets, factory_pos, shipments-এ business_model (agency/direct) |
| D03 কমিশনের হার | commission_agreements → commission_rules; অর্ডার কনফার্মে orders ও order_details-এ basis আর rate কপি হয়ে স্থির হয় |
| D04 টাকার দুই পথ | commission_agreements.money_path আর orders.money_path; পাস-থ্রু পথে factory_payables |
| D05 টাকা পেলে আয় | commission_invoices শুধু মেমো পাওনা; আয়ের জার্নাল হয় commission_receipts বা realizations থেকে; IFRS 15 সেটিং settings-এ |
| D06 ডাইনামিক কারেন্সি | currencies, exchange_rates; টাকার প্রতিটা লেনদেনে কারেন্সি সেট |
| D07 বাংলাদেশি ফ্যাক্টরি, রপ্তানি | exp_forms-এ submit_due_on (১৪ দিন) আর repatriation_due_on (৪ মাস) |
| D08 নিজের LC বনাম ফ্যাক্টরির LC | lcs.is_own; btb_lcs ও export_loans শুধু বন্ড সেটিং চালু থাকলে |
| D09 দুই ভাষা | মাস্টার তালিকায় name ও name_bn |
| D10 বায়ার ভিজিট রাখা | buyer_visits, buyer_visit_members, buyer_visit_expenses (পুরনো ৬টির বদলে ৩টি) |
| D11 শুধু লগইন | user_mfa ঐচ্ছিক; পিসি লকের কোনো টেবিল নেই |
| D14 সব সেটিংস থেকে | settings, setting_logs, posting_rules, tax_rates, number_sequences |

# ৩. সব টেবিলের সাধারণ নিয়ম {.newpage}

1. **নাম:** টেবিল ছোট হাতের ইংরেজি, বহুবচন, snake_case। ফরেন কী `<একবচন>_id`। পুরনো `purchses` নামটা যেমন আছে থাকবে (বদলালে অনেক কোড ভাঙবে), মডেলে `$table` দিয়ে।
2. **প্রাইমারি কী:** `id` bigint unsigned auto increment। সব ফরেন কী bigint unsigned (পুরনো int কলাম বদলানো হবে)।
3. **সাধারণ কলাম** (প্রতিটা হেডার টেবিলে, নিচের তালিকায় আলাদা করে লেখা হয়নি): `status`, `entry_id`, `edit_id`, `deleted_id` (admins-এর id, পুরনো টেবিলের মতো FK ছাড়া, যেন অ্যাডমিন মুছলে আটকে না যায়), `created_at`, `updated_at`, `deleted_at` (soft delete)। লাইন টেবিলে শুধু `created_at`, `updated_at`।
4. **কারেন্সি সেট** (তালিকায় "কারেন্সি সেট" লেখা): `currency_id` → currencies, `exchange_rate` (rate), আর মোটের পাশে `base_amount` বা `base_total` (bdt)।
5. **স্ট্যাটাস ও ধরন:** নতুন টেবিলে enum না, string(30) কোড আর PHP enum ক্লাস। নতুন অবস্থা যোগ করতে ডাটাবেস বদলাতে হয় না (D14)। পুরনো টেবিলের enum যেমন আছে থাকবে।
6. **ফরেন কী:** সবগুলোতে ইনডেক্স; মুছলে আটকাবে (restrict), শুধু লাইন টেবিলে হেডার মুছলে লাইন মুছবে (cascade)। ডাটা নেই বলে পুরনো টেবিলেও এখন FK দেওয়া নিরাপদ।
7. **ইনডেক্স:** ডকুমেন্ট নম্বর unique; লেনদেনের হেডারে (status, তারিখ); polymorphic জোড়ায় (type, id) একসাথে।
8. **ডকুমেন্ট নম্বর:** number_sequences থেকে, ব্রাঞ্চ ও অর্থবছর ধরে।
9. **ইঞ্জিন:** InnoDB, utf8mb4_unicode_ci (বর্তমান সার্ভারের মতো, MariaDB 11.4)।

## টাইপের সংক্ষিপ্ত নাম

| তালিকায় লেখা | আসল টাইপ | কোথায় |
|---|---|---|
| str | varchar(191) | নাম, নম্বর, ঠিকানার ছোট অংশ |
| code | varchar(30) | কোড, স্ট্যাটাস, ধরন |
| text | text | বড় লেখা |
| date / dt | date / datetime | তারিখ ও সময় |
| money | decimal(20,4) | বৈদেশিক কারেন্সির অঙ্ক ও একক দাম |
| bdt | decimal(20,2) | টাকার (ভিত্তি) অঙ্ক, খাতার সাথে মিল রেখে |
| qty | decimal(18,3) | পরিমাণ, ওজন, CBM |
| rate | decimal(18,6) | বিনিময় হার, কমিশন হার |
| pct | decimal(7,4) | শতাংশ |
| int / bool / json | int / tinyint(1) / json | সংখ্যা, হ্যাঁ-না, ছবির মতো সংরক্ষণ |

পুরনো টেবিলের টাকার কলাম decimal(20,2) থেকে বদলানো হচ্ছে না; সেগুলো টাকার (BDT) অঙ্ক। বৈদেশিক অঙ্ক নতুন কলামে আসবে।

# ৪. বর্তমান টেবিল: যা বদলাবে {.newpage}

নিচের ৩০টি টেবিলে শুধু কলাম যোগ, টাইপ ঠিক করা আর ফরেন কী। কোনো পুরনো কলাম মোছা হচ্ছে না (পুরনো রিপোর্ট যেন চলে)। ব্যাচ মানে কোন মাইগ্রেশন ধাপে হবে (৯ নং অংশ)।

| টেবিল | ব্যাচ | পরিবর্তন | নতুন ফরেন কী |
|---|---|---|---|
| `product_stocks` | B3 | stock_id → warehouse_id (bigint); product_id int → bigint; qty int → qty(18,3); type-এ receive, issue, transfer, adjust, return যোগ; color_id, size_id, lot_id, bin_id, order_id; source_type/source_id | product_id → products, warehouse_id → warehouses |
| `warehouses` | B3 | stocks-এর সারি এখানে আনা (টেবিল দুটো এক); code (unique), type (অফিস, স্যাম্পল রুম, ট্রিমস), branch_id | branch_id → branches |
| `users` | B3 | type enum বড় করা: buyer, factory, supplier, forwarder, cnf, bank, lab, agent, hotel, transport (পুরনো customer → buyer, supplier থাকবে); code (unique), country_id, currency_id, payment_term_id, credit_limit, is_bonded, bond_licence_no, bond_expires_on, branch_id; email unique শুধু লগইন থাকলে | country_id → countries, currency_id → currencies, payment_term_id → payment_terms, branch_id → branches |
| `products` | B3 | item_type (finished, fabric, trim, accessory, packing, service, office), uom_id, hs_code_id, sku; product_category_id int → bigint; country_id int → bigint; qty int → qty(18,3) | product_category_id → product_categories, product_brand_id → product_brands, uom_id → uoms, hs_code_id → hs_codes |
| `product_categories` | B3 | parent_id, item_type, code | parent_id → product_categories |
| `accounts` | B3 | account_type (cash, current, savings, erq, fc, margin, od, packing_credit), bank_name, swift, iban, currency_id, branch_id, is_ad_bank | ledger_account_id → ledger_accounts, payment_method_id → payment_methods, currency_id → currencies |
| `ledger_accounts` | B3 | currency_id (FC হিসাবের জন্য), cost_center_required; বায়িং হাউস লেজার সারি যোগ (কমিশন পাওনা, কমিশন আয়, অগ্রিম কমিশন, ফ্যাক্টরি পাওনা, রপ্তানির টাকা, ERQ, মার্জিন, BTB দায়, প্যাকিং ক্রেডিট, FX লাভ-ক্ষতি, ব্যাংক চার্জ, ক্লেইম) | parent_id → ledger_accounts, currency_id → currencies |
| `employees` | B3 | designation_id (পুরনো designation লেখা থাকবে), branch_id, cost_center_id, admin_id (লগইন জোড়া) | department_id → departments, designation_id → designations, branch_id → branches |
| `departments` | B3 | parent_id, head_employee_id, cost_center_id | parent_id → departments |
| `admins` | B3 | employee_id, default_branch_id, locale (bn/en), last_login_at; email ও username unique | role_id → roles, employee_id → employees |
| `general_settings` | B3 | নতুন সেটিং settings টেবিলে যাবে; এখানে শুধু base_currency_id, default_locale যোগ | — |
| `assets` | B3 | asset_category_id, code (unique), branch_id, cost_center_id, location | ledger_account_id → ledger_accounts, account_id → accounts |
| `quotations` | B5 | business_model, inquiry_id, cost_sheet_id, currency_id, exchange_rate, base_total, incoterm_id, payment_term_id, valid_until, revision, branch_id; customer_id int → bigint; অনুমোদন approval_requests-এ (approved_id রেখে, নিজে অনুমোদন বন্ধ) | customer_id → users, currency_id → currencies, inquiry_id → inquiries |
| `quotation_details` | B5 | qty varchar → qty(18,3) (ডাটা নেই, তাই নিরাপদ); style_id, uom_id, factory_price, commission_basis, commission_rate | quotation_id → quotations, product_id → products, style_id → styles |
| `orders` | B5 | business_model (agency/direct), money_path, season_id, buyer_brand_id, merchandiser_id, currency_id, exchange_rate, base_total, incoterm_id, payment_term_id, loading_port_id, destination_port_id, ship_mode, tolerance_pct, revision, commission_agreement_id, commission_basis, commission_rate (কনফার্মে স্থির), confirmed_at, confirmed_by, order_status, branch_id, cost_center_id; customer_id int → bigint | customer_id → users, currency_id → currencies, season_id → seasons, commission_agreement_id → commission_agreements, branch_id → branches |
| `order_details` | B5 | style_id, color_id, uom_id, buyer_price (=price), factory_id, factory_price, commission_basis, commission_rate, commission_amount, ship_on; qty double → qty(18,3); delivery_qty/pending_qty → qty(18,3) | order_id → orders, product_id → products, style_id → styles, factory_id → users |
| `purchses` | B5 | টেবিলের নাম একই থাকবে (মডেলে $table); purchase_type (material, office, service), order_id, currency_id, exchange_rate, base_total, branch_id, cost_center_id; supplier_id int → bigint | supplier_id → users, order_id → orders, currency_id → currencies |
| `purchase_details` | B5 | uom_id, order_detail_id, color_id | purchase_id → purchses, product_id → products |
| `order_payments` | B5 | currency_id, exchange_rate, base_amount, bank_charges, realization_id, commission_receipt_id; customer_id int → bigint | order_id → orders, customer_id → users, account_id → accounts |
| `order_supplier_payments` | B5 | currency_id, exchange_rate, base_amount, factory_payable_id, factory_po_id; supplier_id int → bigint | purchase_id → purchses, supplier_id → users, account_id → accounts |
| `journal_entries` | B5 | branch_id, currency_id, exchange_rate (মূল লেনদেনের), approval; total একই (BDT) | financial_year_id → financial_years, posted_by → admins, reverses_entry_id → journal_entries |
| `journal_lines` | B5 | currency_id, fc_debit, fc_credit, exchange_rate, cost_center_id, order_id (অর্ডারভিত্তিক লাভের জন্য) | journal_entry_id → journal_entries, ledger_account_id → ledger_accounts, cost_center_id → cost_centers |
| `expenses` | B5 | branch_id, cost_center_id, currency_id, exchange_rate, base_amount, buyer_visit_id; category_id int → bigint | category_id → expense_categories, order_id → orders |
| `requisitions` | B5 | branch_id, cost_center_id | employee_id → employees |
| `customer_advances` | B5 | currency_id, exchange_rate, base_amount | customer_id → users, account_id → accounts |
| `supplier_advances` | B5 | currency_id, exchange_rate, base_amount | supplier_id → users, account_id → accounts |
| `cheques` | B5 | currency_id | account_id → accounts |
| `order_returns` | B5 | currency_id, exchange_rate, buyer_claim_id | — |
| `service_invoices` | B5 | currency_id, exchange_rate, base_total, branch_id | customer_id → users |
| `audit_logs` | B5 | branch_id; পুরনো/নতুন মান json (না থাকলে) | — |

## বাদ যাবে

| টেবিল | কখন | শর্ত |
|---|---|---|
| `stocks` | B10 | সারি warehouses-এ নেওয়ার পর; কোড থেকে Stock মডেল সরানোর পর |
| `office_commissions` | B10 | কমিশন মডিউল (commission_agreements, commission_receipts) চালু হওয়ার পর; ডাটা নেই |

## যেমন আছে থাকবে

৯৪টি টেবিল: `account_transfers`, `admin_notifications`, `admin_password_resets`, `arrear_salaries`, `attendance_applications`, `attendance_requests`, `attendances`, `bank_reconciliations`, `cash_advances`, `conveyance_allowance_payments`, `conveyance_allowances`, `countries`, `customer_due_payments`, `customer_loan_payments`, `customer_loans`, `daily_reports`, `deposit_cash_advances`, `deposits`, `depreciation_runs`, `dinos`, `document_terms`, `domain_configs`, `expense_categories`, `expense_details`, `expense_payment_histories`, `extensions`, `failed_jobs`, `festival_bonus_details`, `festival_bonus_payments`, `festival_bonuses`, `financial_years`, `forms`, `frontends`, `histories`, `languages`, `leave_types`, `loan_returns`, `loans`, `login_logs`, `mail_boxes`, `migrations`, `module_types`, `months`, `notification_logs`, `notification_templates`, `official_loan_payments`, `official_loans`, `order_return_details`, `order_return_payments`, `over_time_allowances`, `pages`, `password_reset_tokens`, `password_resets`, `payment_methods`, `permission_role`, `permissions`, `personal_access_tokens`, `product_brands`, `product_damages`, `provident_fund_transactions`, `purchase_return_details`, `purchase_return_payments`, `purchase_returns`, `requisition_details`, `return_cash_advances`, `roles`, `salary_advances`, `salary_bonus_setups`, `salary_deductions`, `salary_generates`, `salary_increments`, `salary_payment_histories`, `salary_setups`, `salary_types`, `service_invoice_payments`, `settlements`, `sms_configs`, `sms_histories`, `subscribers`, `supplier_due_payments`, `support_attachments`, `support_messages`, `support_tickets`, `tax_deductions`, `transaction_histories`, `user_infos`, `user_logins`, `web_bot_hits`, `web_searches`, `web_visits`, `website_clicks`, `website_leads`, `withdrawals`, `years`।

এগুলোতে পরে দরকার হলে ছোট বদল আসতে পারে (যেমন বেতনের টেবিলে branch_id), তবে প্রথম ধাপে না।

# ৫. গুদাম একীকরণ: stocks আর warehouses

এখন দুটো টেবিল একই কাজ করে: `stocks` (শুধু নাম, ঠিকানা) আর `warehouses` (যোগাযোগ সহ)। `product_stocks.stock_id` প্রথমটার দিকে যায়। প্রস্তাব:

1. `warehouses` থাকবে (বেশি তথ্য আছে); code, type, branch_id যোগ।
2. `stocks`-এর প্রতিটা সারি `warehouses`-এ কপি, পুরনো id থেকে নতুন id-এর মিল রাখা (এখন ডাটা নেই, তাই কাজটা সহজ)।
3. `product_stocks.stock_id` → `warehouse_id`, FK সহ।
4. কোডে Stock মডেল ও স্ক্রিন Warehouse-এ সরানো; তারপর B10-এ `stocks` বাদ।
5. নতুন সব নড়াচড়া `stock_movements`-এ; পুরনো `product_stocks` রিপোর্টের জন্য থাকবে যতদিন পুরনো স্ক্রিন চলে।

# ৬. সার্ভারে না থাকা ১৪টি পুরনো টেবিল

কোডে মাইগ্রেশন আছে, কিন্তু সার্ভারের ডাটাবেসে নেই। তাই এই টেবিলের স্ক্রিনগুলো (বায়ার হোটেল, অর্ডার চেকিং, গুদাম প্যাকিং, পরিবহন) এখন সার্ভারে চলে না। **প্রস্তাব: এগুলো আবার বানানো হবে না।** নকশা পুরনো ধরনের, আর নতুন ডিজাইনে এদের কাজ ভালোভাবে আছে।

| পুরনো টেবিল | প্রস্তাব | বদলে কী |
|---|---|---|
| buyer_accounts, buyer_account_transfers | বাদ | পার্টির হিসাব জার্নালেই থাকে (party_type/party_id); আলাদা টেবিল লাগে না |
| buyer_expense_categories, buyer_expense_transactions | বদলে নতুন | buyer_visit_expenses + বর্তমান expense_categories |
| buyer_hotels, buyer_invitations, hotels, hotel_payment_histories | বদলে নতুন | buyer_visits, buyer_visit_members, buyer_visit_expenses; হোটেল একটা পার্টি ধরন (users.type = hotel), পরিশোধ সাধারণ পেমেন্টে |
| order_checking_types, order_checking_reports | বদলে নতুন | inspections, inspection_defects, defect_codes, aql_plans |
| transports, transport_payment_histories | বদলে নতুন | পরিবহন একটা পার্টি ধরন (users.type = transport); বিল freight_bills-এ |
| warehouse_orders, warehouse_order_packagings | বদলে নতুন | packing_lists, cartons |

**কোডে যা হবে (মাইগ্রেশন ব্যাচ B0):** এই ১৪টির মাইগ্রেশন ফাইল `database/migrations/legacy/` ফোল্ডারে সরানো (মুছে ফেলা না, যেন ইতিহাস থাকে, কিন্তু আর চলবে না)। তাদের মডেল, কন্ট্রোলার, রুট আর মেনু সরানো হবে নতুন মডিউলের স্ক্রিন আসার সময়।

**সাথে আরও দুটো পরিষ্কার কাজ (B0):** migrations টেবিলে ১০টি পুরনো রেকর্ড আছে যাদের ফাইল নেই; সেগুলো সরানো। আর সার্ভারে কোনো অ্যাডমিন নেই, তাই প্রথম অ্যাডমিন বানানোর একটা কমান্ড (`php artisan erp:create-admin`)।

# ৭. নতুন টেবিল {.newpage}

মোট ১৫৬টি নতুন টেবিল, ১৬টি মডিউলে। প্রতিটা হেডার টেবিলে সাধারণ কলাম আছে ধরে নিতে হবে (৩ নং অংশ)। "→" মানে ফরেন কী। সব ফরেন কীতে ইনডেক্স আছে; "ইনডেক্স" ঘরে শুধু বাড়তিগুলো।

## ৭.১. ভিত্তি: সেটিংস, ব্রাঞ্চ, কারেন্সি, অনুমোদন, সাধারণ তালিকা

মাইগ্রেশন ব্যাচ B2, ২৫টি টেবিল।

| টেবিল | কাজ | মূল কলাম | বাড়তি ইনডেক্স |
|---|---|---|---|
| `settings` | সব ডাইনামিক সেটিং (D14): কী-মান জোড়া, গ্রুপ ধরে | key (str, unique); group (code); value (text); type (code); is_public (bool) | group |
| `setting_logs` | কোন সেটিং কে কখন বদলাল | setting_id → settings; old_value (text); new_value (text); changed_by → admins | — |
| `branches` | ব্রাঞ্চ/অফিস (D01, company_id নেই) | code (code, unique); name (str); name_bn (str); address (text); phone (str); is_head_office (bool) | — |
| `cost_centers` | খরচের কেন্দ্র: বিভাগ, প্রজেক্ট | code (code, unique); name (str); name_bn (str); branch_id → branches; parent_id → cost_centers; department_id → departments | — |
| `currencies` | ডাইনামিক কারেন্সি (D06), BDT ভিত্তি | code (char(3), unique); name (str); symbol (str); decimals (int); is_base (bool); sort (int) | — |
| `exchange_rates` | দৈনিক রেট, হাতে দেওয়া | currency_id → currencies; rate_date (date); rate (rate); buy_rate (rate); sell_rate (rate); source (code) | unique(currency_id, rate_date) |
| `uoms` | পরিমাপের একক: pcs, dz, yds, kg, ctn | code (code, unique); name (str); base_uom_id → uoms; factor (rate) | — |
| `incoterms` | FOB, CFR, CIF, FCA, DDP … | code (code, unique); name (str); version (str) | — |
| `payment_terms` | LC এট সাইট/ইউজান্স, TT আগে/পরে, DP, DA, CAD | code (code, unique); name (str); type (code); days (int); advance_pct (pct) | — |
| `ports` | বন্দর (UN/LOCODE): সমুদ্র, বিমান, স্থল | code (code, unique); name (str); country_id → countries; type (code) | — |
| `hs_codes` | HS কোড, ডকুমেন্টে লাগে | code (str, unique); description (str); uom_id → uoms | — |
| `seasons` | সিজন: SS27, AW27 | code (code, unique); name (str); year (int); starts_on (date); ends_on (date) | — |
| `number_sequences` | ডকুমেন্ট নম্বর: প্রিফিক্স, ব্রাঞ্চ ও বছরভিত্তিক | doc_type (code); branch_id → branches; financial_year_id → financial_years; prefix (str); next_no (int); padding (int) | unique(doc_type, branch_id, financial_year_id) |
| `attachments` | যেকোনো রেকর্ডে ফাইল (টেক প্যাক, রিপোর্ট, ডকুমেন্ট) | attachable_type (str); attachable_id (bigint); category (code); file_path (str); file_name (str); mime (str); size_kb (int) | index(attachable_type, attachable_id) |
| `approval_workflows` | কোন ডকুমেন্টে কয় ধাপের অনুমোদন | doc_type (code); name (str); branch_id → branches; min_amount (bdt); max_amount (bdt); is_active (bool) | doc_type |
| `approval_steps` | ওয়ার্কফ্লোর ধাপ; নিজের কাজ নিজে অনুমোদন বন্ধ | approval_workflow_id → approval_workflows; step_no (int); role_id → roles; admin_id → admins; allow_self (bool) | unique(approval_workflow_id, step_no) |
| `approval_limits` | রোল/ব্যক্তির টাকার সীমা | role_id → roles; admin_id → admins; doc_type (code); max_amount (bdt) | — |
| `approval_requests` | একটা ডকুমেন্টের চলমান অনুমোদন | approval_workflow_id → approval_workflows; approvable_type (str); approvable_id (bigint); current_step (int); amount (bdt); requested_by → admins; decided_at (dt) | index(approvable_type, approvable_id), status |
| `approval_logs` | প্রতিটা অনুমোদন/ফেরত/বাতিলের লগ | approval_request_id → approval_requests; step_no (int); action (code); acted_by → admins; comment (text) | — |
| `approval_delegations` | ছুটিতে থাকলে অনুমোদন অন্যকে | from_admin_id → admins; to_admin_id → admins; doc_type (code); starts_on (date); ends_on (date) | — |
| `admin_branches` | কোন ব্যবহারকারী কোন ব্রাঞ্চ দেখবে | admin_id → admins; branch_id → branches; is_default (bool) | unique(admin_id, branch_id) |
| `sod_conflicts` | যে দুই পারমিশন একজনের কাছে থাকতে পারবে না | permission_a_id → permissions; permission_b_id → permissions; note (str) | — |
| `designations` | পদবি তালিকা | name (str); name_bn (str); grade (code); department_id → departments | — |
| `asset_categories` | সম্পদের ধরন ও অবচয় নিয়ম | name (str); depreciation_method (code); rate (pct); useful_life (int); ledger_account_id → ledger_accounts | — |
| `reminders` | মেয়াদ/সময়সীমার সতর্কতা (LC, EXP, সার্টিফিকেট) | remindable_type (str); remindable_id (bigint); remind_at (dt); channel (code); admin_id → admins; sent_at (dt) | remind_at, index(remindable_type, remindable_id) |

## ৭.২. পার্টি ও CRM

মাইগ্রেশন ব্যাচ B4, ১০টি টেবিল।

| টেবিল | কাজ | মূল কলাম | বাড়তি ইনডেক্স |
|---|---|---|---|
| `party_contacts` | বায়ার/ফ্যাক্টরির যোগাযোগের মানুষ | user_id → users; name (str); designation (str); email (str); phone (str); is_primary (bool) | — |
| `party_addresses` | বিল, শিপ, নোটিফাই ঠিকানা | user_id → users; type (code); address (text); country_id → countries; port_id → ports | — |
| `party_bank_accounts` | ফ্যাক্টরি/সাপ্লায়ারের ব্যাংক হিসাব (বদল হলে অনুমোদন লাগবে) | user_id → users; bank_name (str); branch_name (str); account_name (str); account_no (str); swift (str); currency_id → currencies; verified_by → admins | — |
| `certificates` | ফ্যাক্টরি/কোম্পানির সার্টিফিকেট ও লাইসেন্স, মেয়াদ সহ | holder_type (str); holder_id (bigint); type (code); number (str); issued_on (date); expires_on (date) | expires_on, index(holder_type, holder_id) |
| `buyer_brands` | বায়ারের ব্র্যান্ড | buyer_id → users; name (str); code (code) | — |
| `opportunities` | লিড/সুযোগ পাইপলাইন | code (code, unique); buyer_id → users; title (str); stage (code); expected_value (money); কারেন্সি সেট; expected_close (date); owner_id → employees; source (code) | stage |
| `communications` | কল, মিটিং, ইমেইল, ভিজিটের লগ | related_type (str); related_id (bigint); type (code); subject (str); body (text); happened_at (dt); next_action_on (date); owner_id → employees | index(related_type, related_id) |
| `buyer_visits` | বায়ার ভিজিট (D10; পুরনো buyer_* টেবিলের বদলে) | code (code, unique); buyer_id → users; purpose (str); arrive_on (date); leave_on (date); host_id → employees; recoverable (bool) | buyer_id |
| `buyer_visit_members` | ভিজিটে কারা এলেন | buyer_visit_id → buyer_visits; name (str); designation (str) | — |
| `buyer_visit_expenses` | হোটেল, গাড়ি, খাবার: পরিমাণ ও কে দেবে | buyer_visit_id → buyer_visits; expense_category_id → expense_categories; vendor_id → users; spent_on (date); amount (money); কারেন্সি সেট; expense_id → expenses | — |

## ৭.৩. প্রোডাক্ট, স্টাইল ও স্যাম্পল

মাইগ্রেশন ব্যাচ B4, ১৪টি টেবিল।

| টেবিল | কাজ | মূল কলাম | বাড়তি ইনডেক্স |
|---|---|---|---|
| `colors` | কালার তালিকা | code (code, unique); name (str); pantone (str) | — |
| `sizes` | সাইজ তালিকা | code (code, unique); name (str); sort (int) | — |
| `size_sets` | সাইজ সেট (S-XXL, 2-14Y) | name (str); buyer_id → users | — |
| `size_set_items` | সেটের সাইজ, ক্রম অনুযায়ী | size_set_id → size_sets; size_id → sizes; sort (int) | unique(size_set_id, size_id) |
| `styles` | স্টাইল লাইব্রেরি | style_no (str); buyer_id → users; buyer_brand_id → buyer_brands; season_id → seasons; product_category_id → product_categories; product_id → products; description (str); gender (code); composition (str); gsm (int); size_set_id → size_sets; hs_code_id → hs_codes; uom_id → uoms; image (str) | unique(buyer_id, style_no) |
| `style_colors` | স্টাইলের কালার | style_id → styles; color_id → colors; buyer_color_code (str) | unique(style_id, color_id) |
| `tech_packs` | টেক প্যাক ভার্সন | style_id → styles; version (int); received_on (date); note (text) | unique(style_id, version) |
| `boms` | স্টাইলের ম্যাটেরিয়াল তালিকা | style_id → styles; version (int); is_active (bool) | — |
| `bom_items` | প্রতি পিসে কাপড়/ট্রিমস | bom_id → boms; product_id → products; color_id → colors; consumption (qty); uom_id → uoms; wastage_pct (pct); placement (str); supplier_id → users | — |
| `sample_types` | প্রোটো, ফিট, PP, সাইজ সেট, শিপমেন্ট | code (code, unique); name (str); sort (int) | — |
| `samples` | স্যাম্পল অনুরোধ থেকে অনুমোদন | code (code, unique); style_id → styles; sample_type_id → sample_types; factory_id → users; qty (qty); required_on (date); sent_on (date); courier (str); awb_no (str); merchandiser_id → employees; result (code) | index(style_id, status) |
| `sample_comments` | বায়ারের মন্তব্য ও ফল | sample_id → samples; commented_on (date); comment (text); result (code) | — |
| `lab_dips` | ল্যাব ডিপ জমা ও অনুমোদন | style_id → styles; color_id → colors; factory_id → users; submit_no (int); submitted_on (date); result (code); result_on (date) | — |
| `trims_approvals` | ট্রিমস/অ্যাকসেসরিজ অনুমোদন | style_id → styles; product_id → products; submitted_on (date); result (code); result_on (date) | — |

## ৭.৪. কস্টিং, ইনকোয়ারি ও কমিশন নিয়ম

মাইগ্রেশন ব্যাচ B4, ৯টি টেবিল।

| টেবিল | কাজ | মূল কলাম | বাড়তি ইনডেক্স |
|---|---|---|---|
| `cost_heads` | খরচের খাত: কাপড়, ট্রিমস, CM, ওয়াশ, টেস্ট, ভাড়া | code (code, unique); name (str); name_bn (str); group (code); sort (int) | — |
| `cost_sheets` | FOB দাম কীভাবে এলো | code (code, unique); style_id → styles; buyer_id → users; business_model (code); কারেন্সি সেট; qty (qty); factory_price (money); commission_basis (code); commission_rate (rate); target_price (money); final_price (money); revision (int) | index(style_id, status) |
| `cost_sheet_items` | খাতভিত্তিক খরচ | cost_sheet_id → cost_sheets; cost_head_id → cost_heads; product_id → products; consumption (qty); unit_price (money); amount (money) | — |
| `cost_sheet_revisions` | আগের রিভিশনের ছবি | cost_sheet_id → cost_sheets; revision (int); snapshot (json); reason (str) | — |
| `inquiries` | বায়ারের ইনকোয়ারি | code (code, unique); buyer_id → users; received_on (date); due_on (date); season_id → seasons; merchandiser_id → employees | buyer_id |
| `inquiry_items` | ইনকোয়ারির স্টাইল ও পরিমাণ | inquiry_id → inquiries; style_id → styles; qty (qty); uom_id → uoms; target_price (money) | — |
| `commission_agreements` | বায়ার/ফ্যাক্টরির সাথে কমিশন চুক্তি (D03, D04) | code (code, unique); buyer_id → users; factory_id → users; payer (code); money_path (code); basis (code); rate (rate); currency_id → currencies; valid_from (date); valid_to (date) | buyer_id, factory_id |
| `commission_rules` | স্তরভিত্তিক হার: বায়ার, চুক্তি, ক্যাটাগরি, স্টাইল | commission_agreement_id → commission_agreements; scope (code); scope_id (bigint); basis (code); rate (rate); min_qty (qty); priority (int) | index(scope, scope_id) |
| `commission_shares` | কমিশনের অংশ এজেন্ট/কর্মীকে | order_id → orders; party_type (code); party_id (bigint); basis (code); rate (rate); amount (money); কারেন্সি সেট | — |

## ৭.৫. মার্চেন্ডাইজিং ও অর্ডার

মাইগ্রেশন ব্যাচ B6, ৭টি টেবিল।

| টেবিল | কাজ | মূল কলাম | বাড়তি ইনডেক্স |
|---|---|---|---|
| `order_size_breakdowns` | অর্ডার লাইনের কালার-সাইজ পরিমাণ | order_detail_id → order_details; color_id → colors; size_id → sizes; qty (qty); price (money) | unique(order_detail_id, color_id, size_id) |
| `order_deliveries` | ভাগে ভাগে শিপমেন্টের সূচি | order_id → orders; order_detail_id → order_details; delivery_no (int); ex_factory_on (date); etd (date); qty (qty); ship_mode (code); destination_port_id → ports | ex_factory_on |
| `order_revisions` | অর্ডার বদলের ভার্সন ও তুলনা | order_id → orders; revision (int); reason (str); before (json); after (json); approved_by → admins | unique(order_id, revision) |
| `delay_reasons` | দেরির কারণ | code (code, unique); name (str) | — |
| `ta_templates` | T&A টেমপ্লেট | name (str); business_model (code); lead_days (int) | — |
| `ta_template_tasks` | টেমপ্লেটের কাজ ও দিন | ta_template_id → ta_templates; name (str); base (code); offset_days (int); role_id → roles; sort (int) | — |
| `ta_tasks` | অর্ডারের আসল সময়সূচি | order_id → orders; ta_template_task_id → ta_template_tasks; name (str); planned_on (date); actual_on (date); responsible_id → employees; delay_reason_id → delay_reasons; remarks (text) | index(order_id, planned_on) |

## ৭.৬. সোর্সিং, ফ্যাক্টরি PO ও প্রোডাকশন

মাইগ্রেশন ব্যাচ B6, ১০টি টেবিল।

| টেবিল | কাজ | মূল কলাম | বাড়তি ইনডেক্স |
|---|---|---|---|
| `factory_evaluations` | ফ্যাক্টরি সক্ষমতা ও মূল্যায়ন | factory_id → users; evaluated_on (date); type (code); score (pct); grade (code); capacity_pcs_month (int); lines (int); valid_until (date) | factory_id |
| `compliance_audits` | সামাজিক/টেকনিক্যাল অডিট | factory_id → users; audit_type (code); auditor (str); audited_on (date); result (code); valid_until (date) | valid_until |
| `rfqs` | ফ্যাক্টরির কাছে দাম চাওয়া | code (code, unique); style_id → styles; order_id → orders; qty (qty); due_on (date) | — |
| `rfq_quotes` | ফ্যাক্টরির দেওয়া দাম | rfq_id → rfqs; factory_id → users; price (money); কারেন্সি সেট; lead_days (int); valid_until (date) | unique(rfq_id, factory_id) |
| `comparative_statements` | তুলনা ও বাছাই (অনুমোদন সহ) | rfq_id → rfqs; selected_quote_id → rfq_quotes; reason (text) | — |
| `nominations` | অর্ডার লাইনে ফ্যাক্টরি নমিনেশন | order_detail_id → order_details; factory_id → users; qty (qty); factory_price (money); কারেন্সি সেট | — |
| `factory_pos` | ফ্যাক্টরিকে অর্ডার | code (code, unique); order_id → orders; factory_id → users; business_model (code); po_date (date); কারেন্সি সেট; total (money); base_total (bdt); ship_on (date) | index(factory_id, status) |
| `factory_po_lines` | PO লাইন, বায়ার অর্ডার লাইনের সাথে জোড়া | factory_po_id → factory_pos; order_detail_id → order_details; qty (qty); price (money); amount (money) | — |
| `material_bookings` | কাপড়/ট্রিমস বুকিং (ডাইরেক্ট মডেলে) | code (code, unique); order_id → orders; supplier_id → users; product_id → products; qty (qty); uom_id → uoms; price (money); কারেন্সি সেট; eta (date) | — |
| `production_updates` | দৈনিক উৎপাদন: কাটিং, সেলাই, ফিনিশিং, প্যাকিং | order_id → orders; factory_id → users; report_on (date); stage (code); color_id → colors; qty (qty); defect_qty (qty); remarks (text) | index(order_id, report_on) |

## ৭.৭. QC ও কমপ্লায়েন্স

মাইগ্রেশন ব্যাচ B6, ৬টি টেবিল।

| টেবিল | কাজ | মূল কলাম | বাড়তি ইনডেক্স |
|---|---|---|---|
| `aql_plans` | AQL পরিকল্পনা | name (str); inspection_level (code); aql_critical (pct); aql_major (pct); aql_minor (pct) | — |
| `defect_codes` | ডিফেক্টের তালিকা | code (code, unique); name (str); name_bn (str); severity (code) | — |
| `inspections` | ইনলাইন, প্রি-ফাইনাল, ফাইনাল ইন্সপেকশন | code (code, unique); order_id → orders; order_delivery_id → order_deliveries; factory_id → users; type (code); inspected_on (date); inspector_id → employees; third_party_id → users; aql_plan_id → aql_plans; lot_qty (qty); sample_qty (qty); critical (int); major (int); minor (int); result (code) | index(order_id, type) |
| `inspection_defects` | ইন্সপেকশনে পাওয়া ডিফেক্ট | inspection_id → inspections; defect_code_id → defect_codes; severity (code); qty (int); remark (str) | — |
| `capas` | সংশোধনী ব্যবস্থা | inspection_id → inspections; action (text); owner_id → employees; due_on (date); closed_on (date) | — |
| `lab_tests` | ল্যাব টেস্ট | order_id → orders; style_id → styles; lab_id → users; test_type (code); sent_on (date); result_on (date); result (code) | — |

## ৭.৮. ইনভেন্টরি ও গুদাম

মাইগ্রেশন ব্যাচ B7, ১১টি টেবিল।

| টেবিল | কাজ | মূল কলাম | বাড়তি ইনডেক্স |
|---|---|---|---|
| `bins` | গুদামের ভেতরের জায়গা | warehouse_id → warehouses; code (code); name (str) | unique(warehouse_id, code) |
| `lots` | লট/ব্যাচ | product_id → products; code (code); received_on (date); expires_on (date) | unique(product_id, code) |
| `grns` | মাল গ্রহণ | code (code, unique); warehouse_id → warehouses; supplier_id → users; purchase_id → purchses; material_booking_id → material_bookings; received_on (date) | index(warehouse_id, received_on) |
| `grn_lines` | গ্রহণের লাইন | grn_id → grns; product_id → products; purchase_detail_id → purchase_details; lot_id → lots; bin_id → bins; qty (qty); uom_id → uoms; unit_cost (money) | — |
| `invoice_matches` | PO-GRN-বিল তিন-দিক মিল | purchase_id → purchses; grn_id → grns; bill_no (str); bill_amount (money); difference (money); matched_by → admins | — |
| `stock_movements` | প্রতিটা স্টক নড়াচড়া (product_stocks-এর পরের ধাপ) | product_id → products; warehouse_id → warehouses; bin_id → bins; lot_id → lots; color_id → colors; size_id → sizes; direction (code); qty (qty); unit_cost (money); source_type (str); source_id (bigint); moved_on (date) | index(product_id, warehouse_id), index(source_type, source_id) |
| `stock_transfers` | গুদাম থেকে গুদামে | code (code, unique); from_warehouse_id → warehouses; to_warehouse_id → warehouses; transfer_on (date) | — |
| `stock_transfer_lines` | ট্রান্সফারের লাইন | stock_transfer_id → stock_transfers; product_id → products; lot_id → lots; qty (qty) | — |
| `stocktakes` | স্টক গণনা | code (code, unique); warehouse_id → warehouses; counted_on (date) | — |
| `stocktake_lines` | গণনার লাইন ও পার্থক্য | stocktake_id → stocktakes; product_id → products; system_qty (qty); counted_qty (qty); difference (qty) | — |
| `reservations` | অর্ডারের জন্য স্টক আটকে রাখা | product_id → products; warehouse_id → warehouses; order_id → orders; qty (qty); released_at (dt) | — |

## ৭.৯. রপ্তানি ডকুমেন্ট, EXP ও কাস্টমস

মাইগ্রেশন ব্যাচ B7, ১৫টি টেবিল।

| টেবিল | কাজ | মূল কলাম | বাড়তি ইনডেক্স |
|---|---|---|---|
| `sales_contracts` | LC ছাড়া রপ্তানির চুক্তি (BTB খোলায় লাগে) | code (code, unique); buyer_id → users; contract_on (date); কারেন্সি সেট; value (money); tolerance_pct (pct); payment_term_id → payment_terms; expires_on (date) | — |
| `sales_contract_orders` | চুক্তির অর্ডার | sales_contract_id → sales_contracts; order_id → orders; value (money) | unique(sales_contract_id, order_id) |
| `proforma_invoices` | PI | code (code, unique); buyer_id → users; order_id → orders; pi_date (date); কারেন্সি সেট; total (money); incoterm_id → incoterms; payment_term_id → payment_terms | — |
| `shipments` | শিপমেন্ট (এক বা একাধিক অর্ডার) | code (code, unique); buyer_id → users; factory_id → users; business_model (code); ship_mode (code); incoterm_id → incoterms; loading_port_id → ports; discharge_port_id → ports; destination (str); forwarder_id → users; vessel (str); voyage (str); ex_factory_on (date); etd (date); eta (date); bl_no (str); bl_date (date) | index(buyer_id, etd) |
| `shipment_lines` | শিপমেন্টে কোন অর্ডার লাইন কত | shipment_id → shipments; order_detail_id → order_details; order_delivery_id → order_deliveries; qty (qty); cartons (int); fob_value (money) | — |
| `commercial_invoices` | কমার্শিয়াল ইনভয়েস | code (code, unique); shipment_id → shipments; buyer_id → users; lc_id (bigint (FK B8-এ)); sales_contract_id → sales_contracts; ci_date (date); কারেন্সি সেট; total (money); base_total (bdt) | — |
| `ci_lines` | ইনভয়েস লাইন | commercial_invoice_id → commercial_invoices; order_detail_id → order_details; description (str); hs_code_id → hs_codes; qty (qty); uom_id → uoms; unit_price (money); amount (money) | — |
| `packing_lists` | প্যাকিং লিস্ট (warehouse_orders-এর বদলে) | code (code, unique); shipment_id → shipments; commercial_invoice_id → commercial_invoices; total_cartons (int); net_kg (qty); gross_kg (qty); cbm (qty) | — |
| `cartons` | কার্টন রেঞ্জ ও সাইজ অনুপাত | packing_list_id → packing_lists; carton_from (int); carton_to (int); order_detail_id → order_details; color_id → colors; size_ratio (json); pcs_per_carton (int); net_kg (qty); gross_kg (qty); dims (str) | — |
| `coo_records` | সার্টিফিকেট অফ অরিজিন/GSP/REX | shipment_id → shipments; type (code); number (str); issued_on (date); issued_by (str) | — |
| `shipping_instructions` | ফরওয়ার্ডারকে নির্দেশনা | shipment_id → shipments; sent_on (date); notify_party (text); consignee (text); marks (text) | — |
| `doc_checklists` | ব্যাংকে যাওয়া ডকুমেন্টের চেকলিস্ট | shipment_id → shipments; doc_type (code); required (bool); ready_on (date); attachment_id → attachments | — |
| `exp_forms` | EXP ফর্ম, ১৪ দিনের সতর্কতা (D07) | exp_no (str, unique); shipment_id → shipments; commercial_invoice_id → commercial_invoices; account_id → accounts; issued_on (date); value (money); কারেন্সি সেট; submit_due_on (date); submitted_on (date); repatriation_due_on (date) | submit_due_on, repatriation_due_on |
| `export_declarations` | বিল অফ এক্সপোর্ট (কাস্টমস) | shipment_id → shipments; number (str); declared_on (date); customs_station (str); cnf_agent_id → users; assessed_value (money) | — |
| `permits` | অনুমতিপত্র (UD, UP ইত্যাদি) | permit_type (code); number (str); related_type (str); related_id (bigint); issued_on (date); expires_on (date) | expires_on |

## ৭.১০. লজিস্টিক্স

মাইগ্রেশন ব্যাচ B7, ৪টি টেবিল।

| টেবিল | কাজ | মূল কলাম | বাড়তি ইনডেক্স |
|---|---|---|---|
| `bookings` | ফরওয়ার্ডারের কাছে বুকিং | code (code, unique); shipment_id → shipments; forwarder_id → users; booking_no (str); booked_on (date); cut_off (dt); container_type (code); container_qty (int) | — |
| `containers` | কনটেইনার ও সিল | shipment_id → shipments; container_no (str); seal_no (str); size (code); cbm (qty) | — |
| `shipment_events` | শিপমেন্টের অবস্থা: ছাড়ল, পৌঁছাল | shipment_id → shipments; event (code); happened_at (dt); location (str); note (str) | index(shipment_id, happened_at) |
| `freight_bills` | ভাড়া, C&F, পরিবহনের বিল (transports-এর বদলে) | shipment_id → shipments; vendor_id → users; cost_head_id → cost_heads; bill_no (str); bill_on (date); amount (money); কারেন্সি সেট; paid_amount (money) | — |

## ৭.১১. LC ও ব্যাংকিং

মাইগ্রেশন ব্যাচ B8, ৯টি টেবিল।

| টেবিল | কাজ | মূল কলাম | বাড়তি ইনডেক্স |
|---|---|---|---|
| `lcs` | নিজের LC আর ফ্যাক্টরির LC (শুধু ট্র্যাকিং), D08 | lc_no (str, unique); kind (code); is_own (bool); buyer_id → users; beneficiary_id → users; issuing_bank (str); account_id → accounts; lc_type (code); কারেন্সি সেট; amount (money); tolerance_pct (pct); issued_on (date); expires_on (date); last_ship_on (date); presentation_days (int); partial_allowed (bool); transship_allowed (bool); payment_term_id → payment_terms; usance_days (int) | expires_on, last_ship_on |
| `lc_orders` | LC-তে কোন অর্ডার কত | lc_id → lcs; order_id → orders; value (money) | unique(lc_id, order_id) |
| `lc_amendments` | LC সংশোধন | lc_id → lcs; amend_no (int); amended_on (date); new_amount (money); new_expires_on (date); new_last_ship_on (date); changes (text) | unique(lc_id, amend_no) |
| `btb_lcs` | ব্যাক-টু-ব্যাক LC (বন্ড সেটিং চালু থাকলে), নিট FOB সীমা | btb_no (str, unique); master_lc_id → lcs; sales_contract_id → sales_contracts; supplier_id → users; account_id → accounts; কারেন্সি সেট; amount (money); margin_pct (pct); margin_amount (money); issued_on (date); expires_on (date); usance_days (int) | expires_on |
| `btb_acceptances` | BTB ডকুমেন্ট গ্রহণ ও পরিশোধের তারিখ | btb_lc_id → btb_lcs; docs_received_on (date); accepted_on (date); amount (money); maturity_on (date); paid_on (date) | maturity_on |
| `lc_document_submissions` | ব্যাংকে ডকুমেন্ট জমা | code (code, unique); lc_id → lcs; commercial_invoice_id → commercial_invoices; account_id → accounts; submitted_on (date); bill_no (str); amount (money); কারেন্সি সেট; accepted_on (date); maturity_on (date) | maturity_on |
| `discrepancies` | ডিসক্রিপেন্সি ও সমাধান | lc_document_submission_id → lc_document_submissions; description (text); fee (money); resolved_on (date) | — |
| `bank_facilities` | ব্যাংকের সীমা: OD, PC, BTB, LTR | bank_name (str); account_id → accounts; facility_type (code); limit_amount (money); কারেন্সি সেট; valid_until (date) | — |
| `export_loans` | প্যাকিং ক্রেডিট/রপ্তানি ঋণ | code (code, unique); bank_facility_id → bank_facilities; lc_id → lcs; sales_contract_id → sales_contracts; disbursed_on (date); amount (money); কারেন্সি সেট; interest_rate (pct); due_on (date); adjusted_amount (money) | due_on |

## ৭.১২. কমিশন আয়, রিয়েলাইজেশন ও ক্লেইম

মাইগ্রেশন ব্যাচ B8, ১২টি টেবিল।

| টেবিল | কাজ | মূল কলাম | বাড়তি ইনডেক্স |
|---|---|---|---|
| `commission_invoices` | শিপমেন্টে কমিশন দাবি; মেমো পাওনা (D05) | code (code, unique); payer_id → users; order_id → orders; shipment_id → shipments; commission_agreement_id → commission_agreements; invoice_on (date); কারেন্সি সেট; amount (money); base_amount (bdt); due_on (date); received_amount (money) | index(payer_id, status), due_on |
| `commission_invoice_lines` | লাইনভিত্তিক কমিশন | commission_invoice_id → commission_invoices; order_detail_id → order_details; qty (qty); basis (code); rate (rate); amount (money) | — |
| `commission_receipts` | কমিশন টাকা পাওয়া; এখানেই আয় (D05) | code (code, unique); payer_id → users; account_id → accounts; received_on (date); কারেন্সি সেট; amount (money); base_amount (bdt); bank_charges (money); journal_entry_id → journal_entries | received_on |
| `commission_receipt_allocations` | কোন টাকা কোন কমিশন ইনভয়েসে | commission_receipt_id → commission_receipts; commission_invoice_id → commission_invoices; amount (money) | — |
| `bill_submissions` | LC ছাড়া (TT/DP/DA) বিল জমা | code (code, unique); commercial_invoice_id → commercial_invoices; account_id → accounts; submitted_on (date); amount (money); কারেন্সি সেট; due_on (date) | due_on |
| `realizations` | রপ্তানির টাকা আসা | code (code, unique); commercial_invoice_id → commercial_invoices; lc_document_submission_id → lc_document_submissions; bill_submission_id → bill_submissions; account_id → accounts; value_on (date); কারেন্সি সেট; invoice_value (money); realized_amount (money); short_amount (money); bank_charges (money); base_amount (bdt); prc_no (str); journal_entry_id → journal_entries | value_on |
| `realization_distributions` | টাকা ভাগ: ERQ, BTB, PC, মার্জিন, ফ্যাক্টরি, কমিশন, FX | realization_id → realizations; head (code); account_id → accounts; ledger_account_id → ledger_accounts; amount (money); base_amount (bdt); reference_type (str); reference_id (bigint) | — |
| `factory_payables` | পাস-থ্রু পথে ফ্যাক্টরির পাওনা (D04) | factory_id → users; order_id → orders; realization_id → realizations; কারেন্সি সেট; amount (money); base_amount (bdt); due_on (date); paid_amount (money) | index(factory_id, status) |
| `buyer_claims` | বায়ারের ক্লেইম | code (code, unique); buyer_id → users; order_id → orders; shipment_id → shipments; claim_type (code); claimed_on (date); কারেন্সি সেট; claimed_amount (money); agreed_amount (money); buyer_share (money); factory_share (money); own_share (money); settle_method (code) | index(buyer_id, status) |
| `claim_lines` | ক্লেইমের লাইন | buyer_claim_id → buyer_claims; order_detail_id → order_details; defect_code_id → defect_codes; qty (qty); amount (money) | — |
| `credit_debit_notes` | ক্রেডিট/ডেবিট নোট | code (code, unique); note_type (code); party_id → users; reference_type (str); reference_id (bigint); কারেন্সি সেট; amount (money); base_amount (bdt); reason (text); journal_entry_id → journal_entries | — |
| `factory_recoveries` | ফ্যাক্টরি থেকে ক্লেইম আদায় | buyer_claim_id → buyer_claims; factory_id → users; amount (money); কারেন্সি সেট; method (code); recovered_on (date) | — |

## ৭.১৩. ফাইন্যান্স ও অ্যাকাউন্টিং

মাইগ্রেশন ব্যাচ B9, ৬টি টেবিল।

| টেবিল | কাজ | মূল কলাম | বাড়তি ইনডেক্স |
|---|---|---|---|
| `posting_rules` | কোন ঘটনায় কোন লেজারে ডেবিট-ক্রেডিট (D14) | event (code); business_model (code); money_path (code); debit_ledger_id → ledger_accounts; credit_ledger_id → ledger_accounts; description (str); is_active (bool) | unique(event, business_model, money_path) |
| `period_locks` | মাস বন্ধ | financial_year_id → financial_years; month (int); locked_at (dt); locked_by → admins | unique(financial_year_id, month) |
| `fx_revaluations` | মাস শেষে বৈদেশিক পাওনার পুনর্মূল্যায়ন | revalued_on (date); currency_id → currencies; rate (rate); ledger_account_id → ledger_accounts; gain_loss (bdt); journal_entry_id → journal_entries | — |
| `tax_rates` | VAT, AIT, উৎসে কর হার, মেয়াদ সহ | tax_type (code); name (str); rate (pct); effective_from (date); effective_to (date); ledger_account_id → ledger_accounts | index(tax_type, effective_from) |
| `bank_statement_lines` | ব্যাংক স্টেটমেন্টের লাইন (মিলানোর জন্য) | bank_reconciliation_id → bank_reconciliations; line_on (date); description (str); debit (bdt); credit (bdt); journal_line_id → journal_lines | — |
| `post_costings` | অর্ডার শেষে আসল খরচ বনাম কস্ট শিট | order_id → orders; cost_head_id → cost_heads; planned (money); actual (money); কারেন্সি সেট | unique(order_id, cost_head_id) |

## ৭.১৪. বাজেট ও ট্রেজারি

মাইগ্রেশন ব্যাচ B9, ৩টি টেবিল।

| টেবিল | কাজ | মূল কলাম | বাড়তি ইনডেক্স |
|---|---|---|---|
| `budgets` | বাজেট (বছর, ব্রাঞ্চ, কস্ট সেন্টার) | financial_year_id → financial_years; branch_id → branches; cost_center_id → cost_centers; name (str); version (int) | — |
| `budget_lines` | মাসভিত্তিক লেজার বাজেট | budget_id → budgets; ledger_account_id → ledger_accounts; month (int); amount (bdt) | unique(budget_id, ledger_account_id, month) |
| `cash_forecasts` | নগদ আসা-যাওয়ার পূর্বাভাস | forecast_on (date); account_id → accounts; direction (code); source_type (str); source_id (bigint); amount (money); কারেন্সি সেট; probability (pct) | forecast_on |

## ৭.১৫. HR ও অ্যাডমিন

মাইগ্রেশন ব্যাচ B9, ৮টি টেবিল।

| টেবিল | কাজ | মূল কলাম | বাড়তি ইনডেক্স |
|---|---|---|---|
| `holidays` | ছুটির দিন | holiday_on (date, unique); name (str); type (code) | — |
| `job_posts` | নিয়োগ বিজ্ঞপ্তি | title (str); department_id → departments; designation_id → designations; vacancies (int); closes_on (date) | — |
| `applicants` | আবেদনকারী | job_post_id → job_posts; name (str); email (str); phone (str); cv_path (str); stage (code) | — |
| `performance_reviews` | বার্ষিক মূল্যায়ন (ঐচ্ছিক) | employee_id → employees; period (str); reviewer_id → employees; score (pct); comment (text) | — |
| `asset_custodies` | সম্পদ কার কাছে | asset_id → assets; employee_id → employees; location (str); given_on (date); returned_on (date) | — |
| `asset_maintenances` | সম্পদ মেরামত | asset_id → assets; vendor_id → users; serviced_on (date); cost (bdt); next_due_on (date) | — |
| `travel_requests` | অফিস ভ্রমণ | employee_id → employees; purpose (str); from_on (date); to_on (date); advance (bdt) | — |
| `vehicles` | অফিসের গাড়ি | reg_no (str, unique); model (str); driver_id → employees; fitness_expires_on (date); tax_token_expires_on (date) | — |

## ৭.১৬. ড্যাশবোর্ড, নিরাপত্তা ও ইন্টিগ্রেশন

মাইগ্রেশন ব্যাচ B9, ৭টি টেবিল।

| টেবিল | কাজ | মূল কলাম | বাড়তি ইনডেক্স |
|---|---|---|---|
| `saved_reports` | সেভ করা রিপোর্ট ফিল্টার | admin_id → admins; report_code (code); name (str); filters (json); is_shared (bool) | — |
| `kpi_targets` | KPI লক্ষ্য | kpi_code (code); branch_id → branches; period (str); target (bdt) | — |
| `report_schedules` | নির্দিষ্ট সময়ে রিপোর্ট ইমেইল (cron) | report_code (code); frequency (code); recipients (text); last_run_at (dt) | — |
| `user_mfa` | ঐচ্ছিক দুই-ধাপ লগইন | admin_id → admins; secret (text(encrypted)); enabled_at (dt); recovery_codes (text(encrypted)) | unique(admin_id) |
| `data_imports` | পুরনো ডাটা আমদানির লগ | type (code); file_path (str); rows_total (int); rows_ok (int); errors (json); imported_by → admins | — |
| `integration_logs` | বাইরের সার্ভিসের সাথে আদান-প্রদানের লগ | service (code); direction (code); endpoint (str); http_status (int); error (text) | service |
| `backup_logs` | ব্যাকআপ চলেছে কি না | backup_type (code); file (str); size_mb (int); offsite_ok (bool); started_at (dt); finished_at (dt) | — |

# ৮. টেবিলগুলোর সম্পর্ক (সংক্ষেপে) {.newpage}

মূল পথগুলো, বাম থেকে ডানে "একটার অনেকগুলো":

- **বায়ার থেকে অর্ডার:** users (buyer) → styles → cost_sheets → quotations → orders → order_details → order_size_breakdowns
- **অর্ডার থেকে ফ্যাক্টরি:** order_details → nominations / factory_po_lines → factory_pos → users (factory)
- **সময়সূচি ও মান:** orders → ta_tasks, production_updates, inspections → inspection_defects
- **স্যাম্পল:** styles → samples → sample_comments; styles → lab_dips, trims_approvals, boms → bom_items
- **শিপমেন্ট:** orders → order_deliveries → shipment_lines → shipments → packing_lists → cartons; shipments → commercial_invoices → ci_lines; shipments → exp_forms, bookings, containers, shipment_events, freight_bills
- **LC:** lcs → lc_orders → orders; lcs → lc_amendments; lcs (নিজের) → btb_lcs → btb_acceptances; bank_facilities → export_loans
- **টাকা আসা:** commercial_invoices → lc_document_submissions বা bill_submissions → realizations → realization_distributions → journal_entries
- **কমিশন:** commission_agreements → commission_rules; orders (হার স্থির) → commission_invoices → commission_invoice_lines; commission_receipts → commission_receipt_allocations → commission_invoices
- **পাস-থ্রু:** realizations → factory_payables → order_supplier_payments
- **ক্লেইম:** shipments → buyer_claims → claim_lines; buyer_claims → factory_recoveries, credit_debit_notes
- **হিসাব:** টাকার সব লেনদেন → journal_entries (source_type, source_id) → journal_lines → ledger_accounts; posting_rules ঠিক করে কোন লেজার
- **অনুমোদন:** যেকোনো ডকুমেন্ট → approval_requests → approval_logs; approval_workflows → approval_steps
- **স্টক:** grns → grn_lines; সব নড়াচড়া → stock_movements → products, warehouses, bins, lots

# ৯. মাইগ্রেশনের ক্রম {.newpage}

প্রতিটা ব্যাচ আলাদা ব্রাঞ্চে, টেস্ট পাস হলে পরেরটা। প্রতিটা টেবিলের জন্য একটা মাইগ্রেশন ফাইল; পুরনো টেবিলে বদল হলে `alter_<table>_...` নামে আলাদা ফাইল। প্রতিটা ব্যাচের আগে ডাটাবেস ব্যাকআপ।

| ব্যাচ | নাম | কী আছে | নতুন টেবিল | পুরনো বদল |
|---|---|---|---|---|
| B0 | পরিষ্কার | ১৪টি পুরনো মাইগ্রেশন legacy ফোল্ডারে; migrations টেবিলের ১০টি পুরনো রেকর্ড; প্রথম অ্যাডমিন কমান্ড | ০ | ০ |
| B1 | টাইপ ঠিক করা | যে FK কলাম int, সেগুলো bigint (customer_id, supplier_id, product_id, category_id ইত্যাদি) | ০ | টাইপ বদল |
| B2 | ভিত্তি | ভিত্তি | ২৫ | ০ |
| B3 | মাস্টার টেবিল বদল | users, products, accounts, ledger_accounts, employees, warehouses সহ; গুদাম একীকরণ | ০ | ১২ |
| B4 | পার্টি থেকে কমিশন | পার্টি ও CRM, প্রোডাক্ট, স্টাইল ও স্যাম্পল, কস্টিং, ইনকোয়ারি ও কমিশন নিয়ম | ৩৩ | ০ |
| B5 | লেনদেনের টেবিল বদল | orders, order_details, quotations, purchses, পেমেন্ট, জার্নাল; FK সহ | ০ | ১৮ |
| B6 | মার্চেন্ডাইজিং থেকে QC | মার্চেন্ডাইজিং ও অর্ডার, সোর্সিং, ফ্যাক্টরি PO ও প্রোডাকশন, QC ও কমপ্লায়েন্স | ২৩ | ০ |
| B7 | গুদাম থেকে শিপমেন্ট | ইনভেন্টরি ও গুদাম, রপ্তানি ডকুমেন্ট, EXP ও কাস্টমস, লজিস্টিক্স | ৩০ | ০ |
| B8 | LC থেকে ক্লেইম | LC ও ব্যাংকিং, কমিশন আয়, রিয়েলাইজেশন ও ক্লেইম | ২১ | ০ |
| B9 | ফাইন্যান্স থেকে নিরাপত্তা | ফাইন্যান্স ও অ্যাকাউন্টিং, বাজেট ও ট্রেজারি, HR ও অ্যাডমিন, ড্যাশবোর্ড, নিরাপত্তা ও ইন্টিগ্রেশন | ২৪ | ০ |
| B10 | বাদ দেওয়া | stocks, office_commissions (নতুন ব্যবস্থা চালুর পর, ব্যবসার নিয়মের ধাপে) | ০ | ২টি বাদ |
| | **মোট** | | **১৫৬** | **৩০ + ২ বাদ** |

**পরে যোগ হওয়া ফরেন কী:** কিছু কলাম যে টেবিলের দিকে যায় সেটা পরের ব্যাচে তৈরি হয়। এগুলো আগে খালি কলাম হিসেবে আসবে, আর B9-এর শেষ মাইগ্রেশনে FK যোগ হবে: `order_payments.realization_id`, `order_payments.commission_receipt_id`, `order_supplier_payments.factory_payable_id`, `order_supplier_payments.factory_po_id`, `order_returns.buyer_claim_id`, `commercial_invoices.lc_id`, `product_stocks.lot_id`, `product_stocks.bin_id` (মোট ৮টি)। পুরনো ১৪টি লিগেসি মাইগ্রেশন ফাইল `database/migrations/legacy` ফোল্ডারে সরানো হয়েছে, তাই চলে না, আর B0 ওদের পুরনো রেকর্ড মুছে দেয়। প্রথম অ্যাডমিন তৈরির জন্য কমান্ড: `php artisan erp:create-admin`।

কেন এই ক্রম: নতুন ভিত্তি টেবিল (কারেন্সি, ব্রাঞ্চ) আগে না থাকলে পুরনো টেবিলে তাদের FK দেওয়া যায় না; আর অর্ডারের বদল (B5) স্টাইল ও কমিশন চুক্তির (B4) পরে, কারণ order_details-এ তাদের FK।

# ১০. CRUD জেনারেটর: কোনটা নেবেন {.newpage}

আপনি যেটা বলছিলেন, একসাথে মডেল, কন্ট্রোলার আর ব্লেড ভিউ সহ পুরো CRUD তৈরি হয়ে যায়, সেটা Laravel-এ "স্টাব (stub) দিয়ে CRUD জেনারেটর"। Laravel নিজে `php artisan make:model -mcr` দিয়ে মডেল আর কন্ট্রোলারের খালি ফাইল বানায়, কিন্তু ফর্ম ও লিস্টের ভিউ বানায় না। পুরো CRUD-এর জন্য নিচের দুটো সবচেয়ে প্রচলিত।

| বিষয় | ibex/crud-generator (সুপারিশ) | Laravel Blueprint (laravel-shift/blueprint) |
|---|---|---|
| Laravel 12 | হ্যাঁ (v2.1.9, মার্চ ২০২৬; Laravel ১০ থেকে ১৩) | হ্যাঁ (v2.13, নভেম্বর ২০২৫) |
| কীভাবে চলে | মাইগ্রেশন চালানোর পর টেবিল থেকে: `php artisan make:crud <table>` | একটা draft.yaml ফাইলে মডেল লিখে `php artisan blueprint:build` |
| কী বানায় | মডেল (রিলেশন সহ), কন্ট্রোলার, ফর্ম রিকোয়েস্ট, index/create/edit/show ব্লেড ভিউ | মডেল, মাইগ্রেশন, কন্ট্রোলার, ফর্ম রিকোয়েস্ট, ফ্যাক্টরি, টেস্ট, রুট |
| ব্লেড ভিউ | পুরো ফর্ম ও লিস্ট, Bootstrap | শুধু খালি ভিউ ফাইল; ফর্ম নিজে লিখতে হয় |
| পুরনো টেবিল বদল | লাগে না, যেকোনো টেবিল থেকে চলে | পারে না, শুধু নতুন টেবিল বানায় |
| নিজের ডিজাইনে ভিউ | স্টাব প্রকাশ করে বদলানো যায় (`vendor:publish --tag=stubs-crud`) | স্টাব বদলানো যায় |
| আমাদের কাজে মিল | ভালো: আগে হাতে মাইগ্রেশন, তারপর টেবিল থেকে CRUD | মাঝারি: ডিজাইন draft.yaml-এ লেখা যায়, কিন্তু পুরনো টেবিল আর ফর্ম বাকি থাকে |

**সুপারিশ: ibex/crud-generator, আমাদের নিজের স্টাব দিয়ে।** ধাপ:

1. প্যাকেজ শুধু ডেভেলপমেন্টে (`composer require ibex/crud-generator --dev`), সার্ভারে যাবে না।
2. স্টাব প্রকাশ করে বদলানো: বর্তমান অ্যাডমিন লেআউট, Select2 ড্রপডাউন, `@lang` দিয়ে দুই ভাষা, পারমিশন চেক, soft delete, ব্রাঞ্চ ফিল্টার, বাংলা তারিখ।
3. একটা নমুনা টেবিলে (যেমন currencies) বানিয়ে দেখা; ঠিক হলে ব্যাচ ধরে সব মাস্টার টেবিলে।
4. তৈরি কোড `app/Modules/<Module>/` ফোল্ডারে সরানো, রুট ও মেনু যোগ, SyncPermissions চালানো।

**জেনারেটর যা পারবে না (হাতে লিখতে হবে):** অনুমোদনের ধাপ, জার্নাল পোস্টিং, কমিশন হিসাব ও হার স্থির করা, স্ট্যাটাস বদলের নিয়ম, হেডার-লাইন একসাথে (যেমন অর্ডার আর তার সাইজ ভাগ), রিয়েলাইজেশনের টাকা ভাগ, প্রিন্টের ডকুমেন্ট আর রিপোর্ট। তাই জেনারেটর মূলত মাস্টার ও সাধারণ ফর্মে সময় বাঁচাবে; লেনদেনের স্ক্রিনে শুধু শুরুর কাঠামো দেবে।

# ১১. আপনার অনুমোদন লাগবে

1. **এই ডিজাইন:** অনুমোদন দিলে B0 থেকে মাইগ্রেশন লেখা শুরু হবে, আলাদা ব্রাঞ্চে।
2. **১৪টি পুরনো টেবিল আবার না বানানো** (৬ নং অংশ)।
3. **stocks বাদ দিয়ে warehouses রাখা** (৫ নং অংশ)।
4. **CRUD জেনারেটর ibex/crud-generator** (১০ নং অংশ)।

এখনো খোলা: D08-এর জন্য বন্ড লাইসেন্স আছে কি না (btb_lcs, export_loans চালু থাকবে কি না সেটিং ঠিক করে; টেবিল দুই অবস্থাতেই থাকবে), আর কর হারের যাচাই (tax_rates-এর ডাটা)।

# ১২. পরিবর্তনের ইতিহাস

| সংস্করণ | তারিখ | কী বদলাল |
|---|---|---|
| ১.০ | ১৪ ডিসেম্বর ২০২৬ | প্রথম সংস্করণ: ৩০টি বদল, ২টি বাদ, ১৫৬টি নতুন টেবিল, ১১টি মাইগ্রেশন ব্যাচ |
