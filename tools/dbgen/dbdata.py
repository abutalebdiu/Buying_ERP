# Database design data. Each new table: (name, purpose_bn, columns, extra_index)
# Column notation: name:type ; FK = name>table ; '!' after name = unique ; M = money set
MOD = []  # (module_code, title_bn, batch, step_ref, [tables])
def mod(code,title,batch,tables): MOD.append((code,title,batch,tables))

mod('A','ভিত্তি: সেটিংস, ব্রাঞ্চ, কারেন্সি, অনুমোদন, সাধারণ তালিকা','B2',[
('settings','সব ডাইনামিক সেটিং (D14): কী-মান জোড়া, গ্রুপ ধরে','key!:str, group:code, value:text, type:code, is_public:bool','group'),
('setting_logs','কোন সেটিং কে কখন বদলাল','setting_id>settings, old_value:text, new_value:text, changed_by>admins','—'),
('branches','ব্রাঞ্চ/অফিস (D01, company_id নেই)','code!:code, name:str, name_bn:str, address:text, phone:str, is_head_office:bool','—'),
('cost_centers','খরচের কেন্দ্র: বিভাগ, প্রজেক্ট','code!:code, name:str, name_bn:str, branch_id>branches, parent_id>cost_centers, department_id>departments','—'),
('currencies','ডাইনামিক কারেন্সি (D06), BDT ভিত্তি','code!:char(3), name:str, symbol:str, decimals:int, is_base:bool, sort:int','—'),
('exchange_rates','দৈনিক রেট, হাতে দেওয়া','currency_id>currencies, rate_date:date, rate:rate, buy_rate:rate, sell_rate:rate, source:code','unique(currency_id, rate_date)'),
('uoms','পরিমাপের একক: pcs, dz, yds, kg, ctn','code!:code, name:str, base_uom_id>uoms, factor:rate','—'),
('incoterms','FOB, CFR, CIF, FCA, DDP …','code!:code, name:str, version:str','—'),
('payment_terms','LC এট সাইট/ইউজান্স, TT আগে/পরে, DP, DA, CAD','code!:code, name:str, type:code, days:int, advance_pct:pct','—'),
('ports','বন্দর (UN/LOCODE): সমুদ্র, বিমান, স্থল','code!:code, name:str, country_id>countries, type:code','—'),
('hs_codes','HS কোড, ডকুমেন্টে লাগে','code!:str, description:str, uom_id>uoms','—'),
('seasons','সিজন: SS27, AW27','code!:code, name:str, year:int, starts_on:date, ends_on:date','—'),
('number_sequences','ডকুমেন্ট নম্বর: প্রিফিক্স, ব্রাঞ্চ ও বছরভিত্তিক','doc_type:code, branch_id>branches, financial_year_id>financial_years, prefix:str, next_no:int, padding:int','unique(doc_type, branch_id, financial_year_id)'),
('attachments','যেকোনো রেকর্ডে ফাইল (টেক প্যাক, রিপোর্ট, ডকুমেন্ট)','attachable_type:str, attachable_id:bigint, category:code, file_path:str, file_name:str, mime:str, size_kb:int','index(attachable_type, attachable_id)'),
('approval_workflows','কোন ডকুমেন্টে কয় ধাপের অনুমোদন','doc_type:code, name:str, branch_id>branches, min_amount:bdt, max_amount:bdt, is_active:bool','doc_type'),
('approval_steps','ওয়ার্কফ্লোর ধাপ; নিজের কাজ নিজে অনুমোদন বন্ধ','approval_workflow_id>approval_workflows, step_no:int, role_id>roles, admin_id>admins, allow_self:bool','unique(approval_workflow_id, step_no)'),
('approval_limits','রোল/ব্যক্তির টাকার সীমা','role_id>roles, admin_id>admins, doc_type:code, max_amount:bdt','—'),
('approval_requests','একটা ডকুমেন্টের চলমান অনুমোদন','approval_workflow_id>approval_workflows, approvable_type:str, approvable_id:bigint, current_step:int, amount:bdt, requested_by>admins, decided_at:dt','index(approvable_type, approvable_id), status'),
('approval_logs','প্রতিটা অনুমোদন/ফেরত/বাতিলের লগ','approval_request_id>approval_requests, step_no:int, action:code, acted_by>admins, comment:text','—'),
('approval_delegations','ছুটিতে থাকলে অনুমোদন অন্যকে','from_admin_id>admins, to_admin_id>admins, doc_type:code, starts_on:date, ends_on:date','—'),
('admin_branches','কোন ব্যবহারকারী কোন ব্রাঞ্চ দেখবে','admin_id>admins, branch_id>branches, is_default:bool','unique(admin_id, branch_id)'),
('sod_conflicts','যে দুই পারমিশন একজনের কাছে থাকতে পারবে না','permission_a_id>permissions, permission_b_id>permissions, note:str','—'),
('designations','পদবি তালিকা','name:str, name_bn:str, grade:code, department_id>departments','—'),
('asset_categories','সম্পদের ধরন ও অবচয় নিয়ম','name:str, depreciation_method:code, rate:pct, useful_life:int, ledger_account_id>ledger_accounts','—'),
('reminders','মেয়াদ/সময়সীমার সতর্কতা (LC, EXP, সার্টিফিকেট)','remindable_type:str, remindable_id:bigint, remind_at:dt, channel:code, admin_id>admins, sent_at:dt','remind_at, index(remindable_type, remindable_id)'),
])

mod('B','পার্টি ও CRM','B4',[
('party_contacts','বায়ার/ফ্যাক্টরির যোগাযোগের মানুষ','user_id>users, name:str, designation:str, email:str, phone:str, is_primary:bool','—'),
('party_addresses','বিল, শিপ, নোটিফাই ঠিকানা','user_id>users, type:code, address:text, country_id>countries, port_id>ports','—'),
('party_bank_accounts','ফ্যাক্টরি/সাপ্লায়ারের ব্যাংক হিসাব (বদল হলে অনুমোদন লাগবে)','user_id>users, bank_name:str, branch_name:str, account_name:str, account_no:str, swift:str, currency_id>currencies, verified_by>admins','—'),
('certificates','ফ্যাক্টরি/কোম্পানির সার্টিফিকেট ও লাইসেন্স, মেয়াদ সহ','holder_type:str, holder_id:bigint, type:code, number:str, issued_on:date, expires_on:date','expires_on, index(holder_type, holder_id)'),
('buyer_brands','বায়ারের ব্র্যান্ড','buyer_id>users, name:str, code:code','—'),
('opportunities','লিড/সুযোগ পাইপলাইন','code!:code, buyer_id>users, title:str, stage:code, expected_value:money, M, expected_close:date, owner_id>employees, source:code','stage'),
('communications','কল, মিটিং, ইমেইল, ভিজিটের লগ','related_type:str, related_id:bigint, type:code, subject:str, body:text, happened_at:dt, next_action_on:date, owner_id>employees','index(related_type, related_id)'),
('buyer_visits','বায়ার ভিজিট (D10; পুরনো buyer_* টেবিলের বদলে)','code!:code, buyer_id>users, purpose:str, arrive_on:date, leave_on:date, host_id>employees, recoverable:bool','buyer_id'),
('buyer_visit_members','ভিজিটে কারা এলেন','buyer_visit_id>buyer_visits, name:str, designation:str','—'),
('buyer_visit_expenses','হোটেল, গাড়ি, খাবার: পরিমাণ ও কে দেবে','buyer_visit_id>buyer_visits, expense_category_id>expense_categories, vendor_id>users, spent_on:date, amount:money, M, expense_id>expenses','—'),
])

mod('C','প্রোডাক্ট, স্টাইল ও স্যাম্পল','B4',[
('colors','কালার তালিকা','code!:code, name:str, pantone:str','—'),
('sizes','সাইজ তালিকা','code!:code, name:str, sort:int','—'),
('size_sets','সাইজ সেট (S-XXL, 2-14Y)','name:str, buyer_id>users','—'),
('size_set_items','সেটের সাইজ, ক্রম অনুযায়ী','size_set_id>size_sets, size_id>sizes, sort:int','unique(size_set_id, size_id)'),
('styles','স্টাইল লাইব্রেরি','style_no:str, buyer_id>users, buyer_brand_id>buyer_brands, season_id>seasons, product_category_id>product_categories, product_id>products, description:str, gender:code, composition:str, gsm:int, size_set_id>size_sets, hs_code_id>hs_codes, uom_id>uoms, image:str','unique(buyer_id, style_no)'),
('style_colors','স্টাইলের কালার','style_id>styles, color_id>colors, buyer_color_code:str','unique(style_id, color_id)'),
('tech_packs','টেক প্যাক ভার্সন','style_id>styles, version:int, received_on:date, note:text','unique(style_id, version)'),
('boms','স্টাইলের ম্যাটেরিয়াল তালিকা','style_id>styles, version:int, is_active:bool','—'),
('bom_items','প্রতি পিসে কাপড়/ট্রিমস','bom_id>boms, product_id>products, color_id>colors, consumption:qty, uom_id>uoms, wastage_pct:pct, placement:str, supplier_id>users','—'),
('sample_types','প্রোটো, ফিট, PP, সাইজ সেট, শিপমেন্ট','code!:code, name:str, sort:int','—'),
('samples','স্যাম্পল অনুরোধ থেকে অনুমোদন','code!:code, style_id>styles, sample_type_id>sample_types, factory_id>users, qty:qty, required_on:date, sent_on:date, courier:str, awb_no:str, merchandiser_id>employees, result:code','index(style_id, status)'),
('sample_comments','বায়ারের মন্তব্য ও ফল','sample_id>samples, commented_on:date, comment:text, result:code','—'),
('lab_dips','ল্যাব ডিপ জমা ও অনুমোদন','style_id>styles, color_id>colors, factory_id>users, submit_no:int, submitted_on:date, result:code, result_on:date','—'),
('trims_approvals','ট্রিমস/অ্যাকসেসরিজ অনুমোদন','style_id>styles, product_id>products, submitted_on:date, result:code, result_on:date','—'),
])

mod('D','কস্টিং, ইনকোয়ারি ও কমিশন নিয়ম','B4',[
('cost_heads','খরচের খাত: কাপড়, ট্রিমস, CM, ওয়াশ, টেস্ট, ভাড়া','code!:code, name:str, name_bn:str, group:code, sort:int','—'),
('cost_sheets','FOB দাম কীভাবে এলো','code!:code, style_id>styles, buyer_id>users, business_model:code, M, qty:qty, factory_price:money, commission_basis:code, commission_rate:rate, target_price:money, final_price:money, revision:int','index(style_id, status)'),
('cost_sheet_items','খাতভিত্তিক খরচ','cost_sheet_id>cost_sheets, cost_head_id>cost_heads, product_id>products, consumption:qty, unit_price:money, amount:money','—'),
('cost_sheet_revisions','আগের রিভিশনের ছবি','cost_sheet_id>cost_sheets, revision:int, snapshot:json, reason:str','—'),
('inquiries','বায়ারের ইনকোয়ারি','code!:code, buyer_id>users, received_on:date, due_on:date, season_id>seasons, merchandiser_id>employees','buyer_id'),
('inquiry_items','ইনকোয়ারির স্টাইল ও পরিমাণ','inquiry_id>inquiries, style_id>styles, qty:qty, uom_id>uoms, target_price:money','—'),
('commission_agreements','বায়ার/ফ্যাক্টরির সাথে কমিশন চুক্তি (D03, D04)','code!:code, buyer_id>users, factory_id>users, payer:code, money_path:code, basis:code, rate:rate, currency_id>currencies, valid_from:date, valid_to:date','buyer_id, factory_id'),
('commission_rules','স্তরভিত্তিক হার: বায়ার, চুক্তি, ক্যাটাগরি, স্টাইল','commission_agreement_id>commission_agreements, scope:code, scope_id:bigint, basis:code, rate:rate, min_qty:qty, priority:int','index(scope, scope_id)'),
('commission_shares','কমিশনের অংশ এজেন্ট/কর্মীকে','order_id>orders, party_type:code, party_id:bigint, basis:code, rate:rate, amount:money, M','—'),
])

mod('E','মার্চেন্ডাইজিং ও অর্ডার','B6',[
('order_size_breakdowns','অর্ডার লাইনের কালার-সাইজ পরিমাণ','order_detail_id>order_details, color_id>colors, size_id>sizes, qty:qty, price:money','unique(order_detail_id, color_id, size_id)'),
('order_deliveries','ভাগে ভাগে শিপমেন্টের সূচি','order_id>orders, order_detail_id>order_details, delivery_no:int, ex_factory_on:date, etd:date, qty:qty, ship_mode:code, destination_port_id>ports','ex_factory_on'),
('order_revisions','অর্ডার বদলের ভার্সন ও তুলনা','order_id>orders, revision:int, reason:str, before:json, after:json, approved_by>admins','unique(order_id, revision)'),
('delay_reasons','দেরির কারণ','code!:code, name:str','—'),
('ta_templates','T&A টেমপ্লেট','name:str, business_model:code, lead_days:int','—'),
('ta_template_tasks','টেমপ্লেটের কাজ ও দিন','ta_template_id>ta_templates, name:str, base:code, offset_days:int, role_id>roles, sort:int','—'),
('ta_tasks','অর্ডারের আসল সময়সূচি','order_id>orders, ta_template_task_id>ta_template_tasks, name:str, planned_on:date, actual_on:date, responsible_id>employees, delay_reason_id>delay_reasons, remarks:text','index(order_id, planned_on)'),
])

mod('F','সোর্সিং, ফ্যাক্টরি PO ও প্রোডাকশন','B6',[
('factory_evaluations','ফ্যাক্টরি সক্ষমতা ও মূল্যায়ন','factory_id>users, evaluated_on:date, type:code, score:pct, grade:code, capacity_pcs_month:int, lines:int, valid_until:date','factory_id'),
('compliance_audits','সামাজিক/টেকনিক্যাল অডিট','factory_id>users, audit_type:code, auditor:str, audited_on:date, result:code, valid_until:date','valid_until'),
('rfqs','ফ্যাক্টরির কাছে দাম চাওয়া','code!:code, style_id>styles, order_id>orders, qty:qty, due_on:date','—'),
('rfq_quotes','ফ্যাক্টরির দেওয়া দাম','rfq_id>rfqs, factory_id>users, price:money, M, lead_days:int, valid_until:date','unique(rfq_id, factory_id)'),
('comparative_statements','তুলনা ও বাছাই (অনুমোদন সহ)','rfq_id>rfqs, selected_quote_id>rfq_quotes, reason:text','—'),
('nominations','অর্ডার লাইনে ফ্যাক্টরি নমিনেশন','order_detail_id>order_details, factory_id>users, qty:qty, factory_price:money, M','—'),
('factory_pos','ফ্যাক্টরিকে অর্ডার','code!:code, order_id>orders, factory_id>users, business_model:code, po_date:date, M, total:money, base_total:bdt, ship_on:date','index(factory_id, status)'),
('factory_po_lines','PO লাইন, বায়ার অর্ডার লাইনের সাথে জোড়া','factory_po_id>factory_pos, order_detail_id>order_details, qty:qty, price:money, amount:money','—'),
('material_bookings','কাপড়/ট্রিমস বুকিং (ডাইরেক্ট মডেলে)','code!:code, order_id>orders, supplier_id>users, product_id>products, qty:qty, uom_id>uoms, price:money, M, eta:date','—'),
('production_updates','দৈনিক উৎপাদন: কাটিং, সেলাই, ফিনিশিং, প্যাকিং','order_id>orders, factory_id>users, report_on:date, stage:code, color_id>colors, qty:qty, defect_qty:qty, remarks:text','index(order_id, report_on)'),
])

mod('G','QC ও কমপ্লায়েন্স','B6',[
('aql_plans','AQL পরিকল্পনা','name:str, inspection_level:code, aql_critical:pct, aql_major:pct, aql_minor:pct','—'),
('defect_codes','ডিফেক্টের তালিকা','code!:code, name:str, name_bn:str, severity:code','—'),
('inspections','ইনলাইন, প্রি-ফাইনাল, ফাইনাল ইন্সপেকশন','code!:code, order_id>orders, order_delivery_id>order_deliveries, factory_id>users, type:code, inspected_on:date, inspector_id>employees, third_party_id>users, aql_plan_id>aql_plans, lot_qty:qty, sample_qty:qty, critical:int, major:int, minor:int, result:code','index(order_id, type)'),
('inspection_defects','ইন্সপেকশনে পাওয়া ডিফেক্ট','inspection_id>inspections, defect_code_id>defect_codes, severity:code, qty:int, remark:str','—'),
('capas','সংশোধনী ব্যবস্থা','inspection_id>inspections, action:text, owner_id>employees, due_on:date, closed_on:date','—'),
('lab_tests','ল্যাব টেস্ট','order_id>orders, style_id>styles, lab_id>users, test_type:code, sent_on:date, result_on:date, result:code','—'),
])

mod('H','ইনভেন্টরি ও গুদাম','B7',[
('bins','গুদামের ভেতরের জায়গা','warehouse_id>warehouses, code:code, name:str','unique(warehouse_id, code)'),
('lots','লট/ব্যাচ','product_id>products, code:code, received_on:date, expires_on:date','unique(product_id, code)'),
('grns','মাল গ্রহণ','code!:code, warehouse_id>warehouses, supplier_id>users, purchase_id>purchses, material_booking_id>material_bookings, received_on:date','index(warehouse_id, received_on)'),
('grn_lines','গ্রহণের লাইন','grn_id>grns, product_id>products, purchase_detail_id>purchase_details, lot_id>lots, bin_id>bins, qty:qty, uom_id>uoms, unit_cost:money','—'),
('invoice_matches','PO-GRN-বিল তিন-দিক মিল','purchase_id>purchses, grn_id>grns, bill_no:str, bill_amount:money, difference:money, matched_by>admins','—'),
('stock_movements','প্রতিটা স্টক নড়াচড়া (product_stocks-এর পরের ধাপ)','product_id>products, warehouse_id>warehouses, bin_id>bins, lot_id>lots, color_id>colors, size_id>sizes, direction:code, qty:qty, unit_cost:money, source_type:str, source_id:bigint, moved_on:date','index(product_id, warehouse_id), index(source_type, source_id)'),
('stock_transfers','গুদাম থেকে গুদামে','code!:code, from_warehouse_id>warehouses, to_warehouse_id>warehouses, transfer_on:date','—'),
('stock_transfer_lines','ট্রান্সফারের লাইন','stock_transfer_id>stock_transfers, product_id>products, lot_id>lots, qty:qty','—'),
('stocktakes','স্টক গণনা','code!:code, warehouse_id>warehouses, counted_on:date','—'),
('stocktake_lines','গণনার লাইন ও পার্থক্য','stocktake_id>stocktakes, product_id>products, system_qty:qty, counted_qty:qty, difference:qty','—'),
('reservations','অর্ডারের জন্য স্টক আটকে রাখা','product_id>products, warehouse_id>warehouses, order_id>orders, qty:qty, released_at:dt','—'),
])

mod('I','রপ্তানি ডকুমেন্ট, EXP ও কাস্টমস','B7',[
('sales_contracts','LC ছাড়া রপ্তানির চুক্তি (BTB খোলায় লাগে)','code!:code, buyer_id>users, contract_on:date, M, value:money, tolerance_pct:pct, payment_term_id>payment_terms, expires_on:date','—'),
('sales_contract_orders','চুক্তির অর্ডার','sales_contract_id>sales_contracts, order_id>orders, value:money','unique(sales_contract_id, order_id)'),
('proforma_invoices','PI','code!:code, buyer_id>users, order_id>orders, pi_date:date, M, total:money, incoterm_id>incoterms, payment_term_id>payment_terms','—'),
('shipments','শিপমেন্ট (এক বা একাধিক অর্ডার)','code!:code, buyer_id>users, factory_id>users, business_model:code, ship_mode:code, incoterm_id>incoterms, loading_port_id>ports, discharge_port_id>ports, destination:str, forwarder_id>users, vessel:str, voyage:str, ex_factory_on:date, etd:date, eta:date, bl_no:str, bl_date:date','index(buyer_id, etd)'),
('shipment_lines','শিপমেন্টে কোন অর্ডার লাইন কত','shipment_id>shipments, order_detail_id>order_details, order_delivery_id>order_deliveries, qty:qty, cartons:int, fob_value:money','—'),
('commercial_invoices','কমার্শিয়াল ইনভয়েস','code!:code, shipment_id>shipments, buyer_id>users, lc_id:bigint (FK B8-এ), sales_contract_id>sales_contracts, ci_date:date, M, total:money, base_total:bdt','—'),
('ci_lines','ইনভয়েস লাইন','commercial_invoice_id>commercial_invoices, order_detail_id>order_details, description:str, hs_code_id>hs_codes, qty:qty, uom_id>uoms, unit_price:money, amount:money','—'),
('packing_lists','প্যাকিং লিস্ট (warehouse_orders-এর বদলে)','code!:code, shipment_id>shipments, commercial_invoice_id>commercial_invoices, total_cartons:int, net_kg:qty, gross_kg:qty, cbm:qty','—'),
('cartons','কার্টন রেঞ্জ ও সাইজ অনুপাত','packing_list_id>packing_lists, carton_from:int, carton_to:int, order_detail_id>order_details, color_id>colors, size_ratio:json, pcs_per_carton:int, net_kg:qty, gross_kg:qty, dims:str','—'),
('coo_records','সার্টিফিকেট অফ অরিজিন/GSP/REX','shipment_id>shipments, type:code, number:str, issued_on:date, issued_by:str','—'),
('shipping_instructions','ফরওয়ার্ডারকে নির্দেশনা','shipment_id>shipments, sent_on:date, notify_party:text, consignee:text, marks:text','—'),
('doc_checklists','ব্যাংকে যাওয়া ডকুমেন্টের চেকলিস্ট','shipment_id>shipments, doc_type:code, required:bool, ready_on:date, attachment_id>attachments','—'),
('exp_forms','EXP ফর্ম, ১৪ দিনের সতর্কতা (D07)','exp_no!:str, shipment_id>shipments, commercial_invoice_id>commercial_invoices, account_id>accounts, issued_on:date, value:money, M, submit_due_on:date, submitted_on:date, repatriation_due_on:date','submit_due_on, repatriation_due_on'),
('export_declarations','বিল অফ এক্সপোর্ট (কাস্টমস)','shipment_id>shipments, number:str, declared_on:date, customs_station:str, cnf_agent_id>users, assessed_value:money','—'),
('permits','অনুমতিপত্র (UD, UP ইত্যাদি)','permit_type:code, number:str, related_type:str, related_id:bigint, issued_on:date, expires_on:date','expires_on'),
])

mod('J','লজিস্টিক্স','B7',[
('bookings','ফরওয়ার্ডারের কাছে বুকিং','code!:code, shipment_id>shipments, forwarder_id>users, booking_no:str, booked_on:date, cut_off:dt, container_type:code, container_qty:int','—'),
('containers','কনটেইনার ও সিল','shipment_id>shipments, container_no:str, seal_no:str, size:code, cbm:qty','—'),
('shipment_events','শিপমেন্টের অবস্থা: ছাড়ল, পৌঁছাল','shipment_id>shipments, event:code, happened_at:dt, location:str, note:str','index(shipment_id, happened_at)'),
('freight_bills','ভাড়া, C&F, পরিবহনের বিল (transports-এর বদলে)','shipment_id>shipments, vendor_id>users, cost_head_id>cost_heads, bill_no:str, bill_on:date, amount:money, M, paid_amount:money','—'),
])

mod('K','LC ও ব্যাংকিং','B8',[
('lcs','নিজের LC আর ফ্যাক্টরির LC (শুধু ট্র্যাকিং), D08','lc_no!:str, kind:code, is_own:bool, buyer_id>users, beneficiary_id>users, issuing_bank:str, account_id>accounts, lc_type:code, M, amount:money, tolerance_pct:pct, issued_on:date, expires_on:date, last_ship_on:date, presentation_days:int, partial_allowed:bool, transship_allowed:bool, payment_term_id>payment_terms, usance_days:int','expires_on, last_ship_on'),
('lc_orders','LC-তে কোন অর্ডার কত','lc_id>lcs, order_id>orders, value:money','unique(lc_id, order_id)'),
('lc_amendments','LC সংশোধন','lc_id>lcs, amend_no:int, amended_on:date, new_amount:money, new_expires_on:date, new_last_ship_on:date, changes:text','unique(lc_id, amend_no)'),
('btb_lcs','ব্যাক-টু-ব্যাক LC (বন্ড সেটিং চালু থাকলে), নিট FOB সীমা','btb_no!:str, master_lc_id>lcs, sales_contract_id>sales_contracts, supplier_id>users, account_id>accounts, M, amount:money, margin_pct:pct, margin_amount:money, issued_on:date, expires_on:date, usance_days:int','expires_on'),
('btb_acceptances','BTB ডকুমেন্ট গ্রহণ ও পরিশোধের তারিখ','btb_lc_id>btb_lcs, docs_received_on:date, accepted_on:date, amount:money, maturity_on:date, paid_on:date','maturity_on'),
('lc_document_submissions','ব্যাংকে ডকুমেন্ট জমা','code!:code, lc_id>lcs, commercial_invoice_id>commercial_invoices, account_id>accounts, submitted_on:date, bill_no:str, amount:money, M, accepted_on:date, maturity_on:date','maturity_on'),
('discrepancies','ডিসক্রিপেন্সি ও সমাধান','lc_document_submission_id>lc_document_submissions, description:text, fee:money, resolved_on:date','—'),
('bank_facilities','ব্যাংকের সীমা: OD, PC, BTB, LTR','bank_name:str, account_id>accounts, facility_type:code, limit_amount:money, M, valid_until:date','—'),
('export_loans','প্যাকিং ক্রেডিট/রপ্তানি ঋণ','code!:code, bank_facility_id>bank_facilities, lc_id>lcs, sales_contract_id>sales_contracts, disbursed_on:date, amount:money, M, interest_rate:pct, due_on:date, adjusted_amount:money','due_on'),
])

mod('L','কমিশন আয়, রিয়েলাইজেশন ও ক্লেইম','B8',[
('commission_invoices','শিপমেন্টে কমিশন দাবি; মেমো পাওনা (D05)','code!:code, payer_id>users, order_id>orders, shipment_id>shipments, commission_agreement_id>commission_agreements, invoice_on:date, M, amount:money, base_amount:bdt, due_on:date, received_amount:money','index(payer_id, status), due_on'),
('commission_invoice_lines','লাইনভিত্তিক কমিশন','commission_invoice_id>commission_invoices, order_detail_id>order_details, qty:qty, basis:code, rate:rate, amount:money','—'),
('commission_receipts','কমিশন টাকা পাওয়া; এখানেই আয় (D05)','code!:code, payer_id>users, account_id>accounts, received_on:date, M, amount:money, base_amount:bdt, bank_charges:money, journal_entry_id>journal_entries','received_on'),
('commission_receipt_allocations','কোন টাকা কোন কমিশন ইনভয়েসে','commission_receipt_id>commission_receipts, commission_invoice_id>commission_invoices, amount:money','—'),
('bill_submissions','LC ছাড়া (TT/DP/DA) বিল জমা','code!:code, commercial_invoice_id>commercial_invoices, account_id>accounts, submitted_on:date, amount:money, M, due_on:date','due_on'),
('realizations','রপ্তানির টাকা আসা','code!:code, commercial_invoice_id>commercial_invoices, lc_document_submission_id>lc_document_submissions, bill_submission_id>bill_submissions, account_id>accounts, value_on:date, M, invoice_value:money, realized_amount:money, short_amount:money, bank_charges:money, base_amount:bdt, prc_no:str, journal_entry_id>journal_entries','value_on'),
('realization_distributions','টাকা ভাগ: ERQ, BTB, PC, মার্জিন, ফ্যাক্টরি, কমিশন, FX','realization_id>realizations, head:code, account_id>accounts, ledger_account_id>ledger_accounts, amount:money, base_amount:bdt, reference_type:str, reference_id:bigint','—'),
('factory_payables','পাস-থ্রু পথে ফ্যাক্টরির পাওনা (D04)','factory_id>users, order_id>orders, realization_id>realizations, M, amount:money, base_amount:bdt, due_on:date, paid_amount:money','index(factory_id, status)'),
('buyer_claims','বায়ারের ক্লেইম','code!:code, buyer_id>users, order_id>orders, shipment_id>shipments, claim_type:code, claimed_on:date, M, claimed_amount:money, agreed_amount:money, buyer_share:money, factory_share:money, own_share:money, settle_method:code','index(buyer_id, status)'),
('claim_lines','ক্লেইমের লাইন','buyer_claim_id>buyer_claims, order_detail_id>order_details, defect_code_id>defect_codes, qty:qty, amount:money','—'),
('credit_debit_notes','ক্রেডিট/ডেবিট নোট','code!:code, note_type:code, party_id>users, reference_type:str, reference_id:bigint, M, amount:money, base_amount:bdt, reason:text, journal_entry_id>journal_entries','—'),
('factory_recoveries','ফ্যাক্টরি থেকে ক্লেইম আদায়','buyer_claim_id>buyer_claims, factory_id>users, amount:money, M, method:code, recovered_on:date','—'),
])

mod('M','ফাইন্যান্স ও অ্যাকাউন্টিং','B9',[
('posting_rules','কোন ঘটনায় কোন লেজারে ডেবিট-ক্রেডিট (D14)','event:code, business_model:code, money_path:code, debit_ledger_id>ledger_accounts, credit_ledger_id>ledger_accounts, description:str, is_active:bool','unique(event, business_model, money_path)'),
('period_locks','মাস বন্ধ','financial_year_id>financial_years, month:int, locked_at:dt, locked_by>admins','unique(financial_year_id, month)'),
('fx_revaluations','মাস শেষে বৈদেশিক পাওনার পুনর্মূল্যায়ন','revalued_on:date, currency_id>currencies, rate:rate, ledger_account_id>ledger_accounts, gain_loss:bdt, journal_entry_id>journal_entries','—'),
('tax_rates','VAT, AIT, উৎসে কর হার, মেয়াদ সহ','tax_type:code, name:str, rate:pct, effective_from:date, effective_to:date, ledger_account_id>ledger_accounts','index(tax_type, effective_from)'),
('bank_statement_lines','ব্যাংক স্টেটমেন্টের লাইন (মিলানোর জন্য)','bank_reconciliation_id>bank_reconciliations, line_on:date, description:str, debit:bdt, credit:bdt, journal_line_id>journal_lines','—'),
('post_costings','অর্ডার শেষে আসল খরচ বনাম কস্ট শিট','order_id>orders, cost_head_id>cost_heads, planned:money, actual:money, M','unique(order_id, cost_head_id)'),
])

mod('N','বাজেট ও ট্রেজারি','B9',[
('budgets','বাজেট (বছর, ব্রাঞ্চ, কস্ট সেন্টার)','financial_year_id>financial_years, branch_id>branches, cost_center_id>cost_centers, name:str, version:int','—'),
('budget_lines','মাসভিত্তিক লেজার বাজেট','budget_id>budgets, ledger_account_id>ledger_accounts, month:int, amount:bdt','unique(budget_id, ledger_account_id, month)'),
('cash_forecasts','নগদ আসা-যাওয়ার পূর্বাভাস','forecast_on:date, account_id>accounts, direction:code, source_type:str, source_id:bigint, amount:money, M, probability:pct','forecast_on'),
])

mod('O','HR ও অ্যাডমিন','B9',[
('holidays','ছুটির দিন','holiday_on!:date, name:str, type:code','—'),
('job_posts','নিয়োগ বিজ্ঞপ্তি','title:str, department_id>departments, designation_id>designations, vacancies:int, closes_on:date','—'),
('applicants','আবেদনকারী','job_post_id>job_posts, name:str, email:str, phone:str, cv_path:str, stage:code','—'),
('performance_reviews','বার্ষিক মূল্যায়ন (ঐচ্ছিক)','employee_id>employees, period:str, reviewer_id>employees, score:pct, comment:text','—'),
('asset_custodies','সম্পদ কার কাছে','asset_id>assets, employee_id>employees, location:str, given_on:date, returned_on:date','—'),
('asset_maintenances','সম্পদ মেরামত','asset_id>assets, vendor_id>users, serviced_on:date, cost:bdt, next_due_on:date','—'),
('travel_requests','অফিস ভ্রমণ','employee_id>employees, purpose:str, from_on:date, to_on:date, advance:bdt','—'),
('vehicles','অফিসের গাড়ি','reg_no!:str, model:str, driver_id>employees, fitness_expires_on:date, tax_token_expires_on:date','—'),
])

mod('P','ড্যাশবোর্ড, নিরাপত্তা ও ইন্টিগ্রেশন','B9',[
('saved_reports','সেভ করা রিপোর্ট ফিল্টার','admin_id>admins, report_code:code, name:str, filters:json, is_shared:bool','—'),
('kpi_targets','KPI লক্ষ্য','kpi_code:code, branch_id>branches, period:str, target:bdt','—'),
('report_schedules','নির্দিষ্ট সময়ে রিপোর্ট ইমেইল (cron)','report_code:code, frequency:code, recipients:text, last_run_at:dt','—'),
('user_mfa','ঐচ্ছিক দুই-ধাপ লগইন','admin_id>admins, secret:text(encrypted), enabled_at:dt, recovery_codes:text(encrypted)','unique(admin_id)'),
('data_imports','পুরনো ডাটা আমদানির লগ','type:code, file_path:str, rows_total:int, rows_ok:int, errors:json, imported_by>admins','—'),
('integration_logs','বাইরের সার্ভিসের সাথে আদান-প্রদানের লগ','service:code, direction:code, endpoint:str, http_status:int, error:text','service'),
('backup_logs','ব্যাকআপ চলেছে কি না','backup_type:code, file:str, size_mb:int, offsite_ok:bool, started_at:dt, finished_at:dt','—'),
])
