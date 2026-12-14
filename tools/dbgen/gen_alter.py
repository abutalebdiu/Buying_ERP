import os,sys,hashlib
OUT=sys.argv[1]
def nm(t,c,k):
    n=f"{t}_{c}_{k}"
    return n if len(n)<=64 else f"{t[:30]}_{hashlib.md5(n.encode()).hexdigest()[:8]}_{k}"
U="unsignedBigInteger('%s')->nullable()"
def c(name,typ='u',extra=''):
    m={'u':U%name,'code':f"string('{name}', 30)->nullable()",'str':f"string('{name}', 191)->nullable()",'money':f"decimal('{name}', 20, 4)->default(0)",
       'bdt':f"decimal('{name}', 20, 2)->default(0)",'rate':f"decimal('{name}', 18, 6)->default(0)",'xr':f"decimal('{name}', 18, 6)->default(1)",'pct':f"decimal('{name}', 7, 4)->default(0)",
       'qty':f"decimal('{name}', 18, 3)->default(0)",'bool':f"boolean('{name}')->default(false)",'date':f"date('{name}')->nullable()",'dt':f"dateTime('{name}')->nullable()",
       'int':f"integer('{name}')->nullable()",'text':f"text('{name}')->nullable()",'locale':f"string('{name}', 5)->default('bn')",'char3':f"char('{name}', 3)->nullable()"}[typ]
    return (name,m+extra)
CUR=lambda base='base_amount':[c('currency_id'),c('exchange_rate','xr'),c(base,'bdt')]
# (table, batch, seq, label, adds, fks{col:ref}, uniques[col])
A=[
('users','B3',1,'party types and trade terms',[c('code','code'),c('country_id'),c('currency_id'),c('payment_term_id'),c('credit_limit','bdt'),c('is_bonded','bool'),c('bond_licence_no','str'),c('bond_expires_on','date'),c('branch_id')],
 {'country_id':'countries','currency_id':'currencies','payment_term_id':'payment_terms','branch_id':'branches'},['code']),
('products','B3',2,'item type, unit, HS code',[c('item_type','code',"->default('finished')"),c('uom_id'),c('hs_code_id'),c('sku','str')],
 {'product_category_id':'product_categories','product_brand_id':'product_brands','uom_id':'uoms','hs_code_id':'hs_codes'},[]),
('product_categories','B3',3,'category tree and item type',[c('parent_id'),c('item_type','code',"->default('finished')"),c('code','code')],{'parent_id':'product_categories'},[]),
('accounts','B3',4,'bank account types, currency, SWIFT',[c('account_type','code',"->default('current')"),c('bank_name','str'),c('swift','str'),c('iban','str'),c('currency_id'),c('branch_id'),c('is_ad_bank','bool')],
 {'ledger_account_id':'ledger_accounts','payment_method_id':'payment_methods','currency_id':'currencies','branch_id':'branches'},[]),
('ledger_accounts','B3',5,'foreign-currency ledgers',[c('currency_id'),c('cost_center_required','bool')],{'parent_id':'ledger_accounts','currency_id':'currencies'},[]),
('employees','B3',6,'designation, branch, cost centre, login link',[c('designation_id'),c('branch_id'),c('cost_center_id'),c('admin_id')],
 {'department_id':'departments','designation_id':'designations','branch_id':'branches','cost_center_id':'cost_centers','admin_id':'admins'},[]),
('departments','B3',7,'department tree, head, cost centre',[c('parent_id'),c('head_employee_id'),c('cost_center_id')],{'parent_id':'departments','head_employee_id':'employees','cost_center_id':'cost_centers'},[]),
('admins','B3',8,'employee link, default branch, language',[c('employee_id'),c('default_branch_id'),c('locale','locale'),c('last_login_at','dt')],
 {'role_id':'roles','employee_id':'employees','default_branch_id':'branches'},[]),
('general_settings','B3',9,'base currency and default language',[c('base_currency_id'),c('default_locale','locale')],{'base_currency_id':'currencies'},[]),
('assets','B3',10,'asset category, code, branch, cost centre',[c('asset_category_id'),c('code','code'),c('branch_id'),c('cost_center_id'),c('location','str')],
 {'asset_category_id':'asset_categories','branch_id':'branches','cost_center_id':'cost_centers','ledger_account_id':'ledger_accounts','account_id':'accounts'},['code']),
# B5
('quotations','B5',1,'business model, currency, terms, revision',[c('business_model','code',"->default('agency')"),c('inquiry_id'),c('cost_sheet_id')]+CUR('base_total')+[c('incoterm_id'),c('payment_term_id'),c('valid_until','date'),c('revision','int'),c('branch_id')],
 {'customer_id':'users','inquiry_id':'inquiries','cost_sheet_id':'cost_sheets','currency_id':'currencies','incoterm_id':'incoterms','payment_term_id':'payment_terms','branch_id':'branches'},[]),
('quotation_details','B5',2,'style, unit, factory price, commission',[c('style_id'),c('uom_id'),c('factory_price','money'),c('commission_basis','code'),c('commission_rate','rate')],
 {'quotation_id':'quotations','product_id':'products','style_id':'styles','uom_id':'uoms'},[]),
('orders','B5',3,'business model, money path, currency, terms, frozen commission',[c('business_model','code',"->default('agency')"),c('money_path','code',"->default('pass_through')"),c('season_id'),c('buyer_brand_id'),c('merchandiser_id')]+CUR('base_total')+
 [c('incoterm_id'),c('payment_term_id'),c('loading_port_id'),c('destination_port_id'),c('ship_mode','code'),c('tolerance_pct','pct'),c('revision','int'),c('commission_agreement_id'),c('commission_basis','code'),c('commission_rate','rate'),c('confirmed_at','dt'),c('confirmed_by'),c('order_status','code',"->default('Draft')"),c('branch_id'),c('cost_center_id')],
 {'customer_id':'users','season_id':'seasons','buyer_brand_id':'buyer_brands','merchandiser_id':'employees','currency_id':'currencies','incoterm_id':'incoterms','payment_term_id':'payment_terms','loading_port_id':'ports','destination_port_id':'ports','commission_agreement_id':'commission_agreements','branch_id':'branches','cost_center_id':'cost_centers'},[]),
('order_details','B5',4,'style, factory, two prices, commission',[c('style_id'),c('color_id'),c('uom_id'),c('buyer_price','money'),c('factory_id'),c('factory_price','money'),c('commission_basis','code'),c('commission_rate','rate'),c('commission_amount','money'),c('ship_on','date')],
 {'order_id':'orders','product_id':'products','style_id':'styles','color_id':'colors','uom_id':'uoms','factory_id':'users'},[]),
('purchses','B5',5,'purchase type, order link, currency',[c('purchase_type','code',"->default('material')"),c('order_id')]+CUR('base_total')+[c('branch_id'),c('cost_center_id')],
 {'supplier_id':'users','order_id':'orders','currency_id':'currencies','branch_id':'branches','cost_center_id':'cost_centers'},[]),
('purchase_details','B5',6,'unit, order line, colour',[c('uom_id'),c('order_detail_id'),c('color_id')],{'purchase_id':'purchses','product_id':'products','uom_id':'uoms','order_detail_id':'order_details','color_id':'colors'},[]),
('order_payments','B5',7,'currency, bank charges, realization and commission receipt links',CUR()+[c('bank_charges','bdt'),c('realization_id'),c('commission_receipt_id')],
 {'order_id':'orders','customer_id':'users','account_id':'accounts','currency_id':'currencies'},[]),
('order_supplier_payments','B5',8,'currency, factory payable and factory PO links',CUR()+[c('factory_payable_id'),c('factory_po_id')],
 {'purchase_id':'purchses','supplier_id':'users','account_id':'accounts','currency_id':'currencies'},[]),
('journal_entries','B5',9,'branch and source currency',[c('branch_id'),c('currency_id'),c('exchange_rate','xr')],
 {'financial_year_id':'financial_years','posted_by':'admins','reverses_entry_id':'journal_entries','branch_id':'branches','currency_id':'currencies'},[]),
('journal_lines','B5',10,'foreign currency amounts, cost centre, order',[c('currency_id'),c('fc_debit','money'),c('fc_credit','money'),c('exchange_rate','xr'),c('cost_center_id'),c('order_id')],
 {'journal_entry_id':'journal_entries','ledger_account_id':'ledger_accounts','currency_id':'currencies','cost_center_id':'cost_centers','order_id':'orders'},[]),
('expenses','B5',11,'branch, cost centre, currency, buyer visit',[c('branch_id'),c('cost_center_id')]+CUR()+[c('buyer_visit_id')],
 {'category_id':'expense_categories','order_id':'orders','branch_id':'branches','cost_center_id':'cost_centers','currency_id':'currencies','buyer_visit_id':'buyer_visits'},[]),
('requisitions','B5',12,'branch and cost centre',[c('branch_id'),c('cost_center_id')],{'employee_id':'employees','branch_id':'branches','cost_center_id':'cost_centers'},[]),
('customer_advances','B5',13,'currency',CUR(),{'customer_id':'users','account_id':'accounts','currency_id':'currencies'},[]),
('supplier_advances','B5',14,'currency',CUR(),{'supplier_id':'users','account_id':'accounts','currency_id':'currencies'},[]),
('cheques','B5',15,'currency',[c('currency_id')],{'account_id':'accounts','currency_id':'currencies'},[]),
('order_returns','B5',16,'currency, buyer claim link',[c('currency_id'),c('exchange_rate','xr'),c('buyer_claim_id')],{'currency_id':'currencies'},[]),
('service_invoices','B5',17,'currency and branch',CUR('base_total')+[c('branch_id')],{'customer_id':'users','currency_id':'currencies','branch_id':'branches'},[]),
('audit_logs','B5',18,'branch',[c('branch_id')],{},[]),
]
def php(t,b,seq,label,adds,fks,uniq):
    bn=int(b[1:])
    newcols=[a[0] for a in adds]
    up=[f"$t->{d};" for _,d in adds]
    for u in uniq: up.append(f"$t->unique('{u}', '{nm(t,u,'unique')}');")
    for col,ref in fks.items(): up.append(f"$t->foreign('{col}', '{nm(t,col,'fk')}')->references('id')->on('{ref}')->restrictOnDelete();")
    dn=[f"$t->dropForeign('{nm(t,col,'fk')}');" for col in fks]+[f"$t->dropUnique('{nm(t,u,'unique')}');" for u in uniq]
    oldfk=[nm(t,col,'fk') for col in fks if col not in newcols]
    idx=''.join(f"\n        if (Schema::hasIndex('{t}', '{n}')) {{\n            Schema::table('{t}', fn (Blueprint $t) => $t->dropIndex('{n}'));\n        }}" for n in oldfk)
    dn2=f"$t->dropColumn([{', '.join(repr(x) for x in newcols)}]);" if newcols else ''
    I='\n            '
    src=f"""<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

// {b}: {t}: {label}
// Only adds columns and foreign keys; no existing column is removed or renamed.
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{{
    public function up(): void
    {{
        Schema::table('{t}', function (Blueprint $t) {{
            {I.join(up)}
        }});
    }}

    public function down(): void
    {{
        Schema::table('{t}', function (Blueprint $t) {{
            {I.join(dn)}
        }});{idx}
        Schema::table('{t}', function (Blueprint $t) {{
            {dn2}
        }});
    }}
}};
"""
    seqn = seq+100 if b=='B3' else seq+100
    open(os.path.join(OUT,f"2026_12_15_{bn:02d}{seqn:04d}_alter_{t}_table.php"),'w').write(src)
for a in A: php(*a)
print(len(A))
