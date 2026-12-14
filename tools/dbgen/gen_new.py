import re, hashlib, os, sys
exec(open(os.path.join(os.path.dirname(os.path.abspath(__file__)),'dbdata.py')).read())
OUT=sys.argv[1]
BNUM={'B2':2,'B4':4,'B6':6,'B7':7,'B8':8,'B9':9}
LINES={'setting_logs':'setting_id','approval_steps':'approval_workflow_id','approval_logs':'approval_request_id','size_set_items':'size_set_id',
'style_colors':'style_id','bom_items':'bom_id','sample_comments':'sample_id','cost_sheet_items':'cost_sheet_id','cost_sheet_revisions':'cost_sheet_id',
'inquiry_items':'inquiry_id','commission_rules':'commission_agreement_id','order_size_breakdowns':'order_detail_id','ta_template_tasks':'ta_template_id',
'rfq_quotes':'rfq_id','factory_po_lines':'factory_po_id','inspection_defects':'inspection_id','grn_lines':'grn_id','stock_transfer_lines':'stock_transfer_id',
'stocktake_lines':'stocktake_id','sales_contract_orders':'sales_contract_id','shipment_lines':'shipment_id','ci_lines':'commercial_invoice_id','cartons':'packing_list_id',
'lc_orders':'lc_id','lc_amendments':'lc_id','btb_acceptances':'btb_lc_id','discrepancies':'lc_document_submission_id','commission_invoice_lines':'commission_invoice_id',
'commission_receipt_allocations':'commission_receipt_id','realization_distributions':'realization_id','claim_lines':'buyer_claim_id','budget_lines':'budget_id',
'bank_statement_lines':'bank_reconciliation_id','buyer_visit_members':'buyer_visit_id','buyer_visit_expenses':'buyer_visit_id','size_set_items':'size_set_id'}
def nm(table,cols,kind):
    n=f"{table}_{'_'.join(cols)}_{kind}"
    if len(n)>64: n=f"{table[:30]}_{hashlib.md5(n.encode()).hexdigest()[:8]}_{kind}"
    return n
def split(s): return [x.strip() for x in re.split(r',\s*(?![^()]*\))',s) if x.strip()]
TYPES={'str':"string('%s', 191)",'code':"string('%s', 30)",'text':"text('%s')",'json':"json('%s')",'date':"date('%s')",'dt':"dateTime('%s')",
'int':"integer('%s')",'bool':"boolean('%s')",'money':"decimal('%s', 20, 4)",'bdt':"decimal('%s', 20, 2)",'qty':"decimal('%s', 18, 3)",
'rate':"decimal('%s', 18, 6)",'pct':"decimal('%s', 7, 4)",'char(3)':"char('%s', 3)",'bigint':"unsignedBigInteger('%s')",'text(encrypted)':"text('%s')"}
DEFAULTS={'bool':'->default(false)','money':'->default(0)','bdt':'->default(0)','qty':'->default(0)','pct':'->default(0)','int':'->nullable()','rate':'->default(0)'}
def gen(table,purpose,cols,extra,batch):
    L=[]; fks=[]; line=table in LINES
    names=[c.split(':')[0].split('>')[0].rstrip('!') for c in split(cols)]
    for c in split(cols):
        if c=='M':
            L.append(f"$t->foreignId('currency_id')->nullable()->constrained('currencies')->restrictOnDelete();")
            L.append("$t->decimal('exchange_rate', 18, 6)->default(1);")
            if not ({'base_amount','base_total'}&set(names)): L.append("$t->decimal('base_amount', 20, 2)->default(0);")
            continue
        if '>' in c:
            col,ref=c.split('>'); col=col.strip(); ref=ref.strip()
            if line and col==LINES[table]:
                L.append(f"$t->unsignedBigInteger('{col}');"); fks.append((col,ref,'cascade'))
            else:
                L.append(f"$t->unsignedBigInteger('{col}')->nullable();"); fks.append((col,ref,'restrict'))
            continue
        col,typ=c.split(':',1); uniq=col.endswith('!'); col=col.rstrip('!')
        typ=typ.split(' (')[0].strip()
        if col=='rate' and typ=='rate' and 'exchange' not in table: pass
        if col in ('exchange_rate',): d="->default(1)"
        else: d=DEFAULTS.get(typ,'->nullable()')
        if uniq: d='' 
        if col=='lc_id' and table=='commercial_invoices': L.append("$t->unsignedBigInteger('lc_id')->nullable()->index(); // FK added in B9 (lcs is created in B8)"); continue
        L.append(f"$t->{TYPES[typ] % col}{d};" + (f" $t->unique('{col}', '{nm(table,[col],'unique')}');" if uniq else ''))
    if not line:
        L.append("$t->string('status', 30)->default('Active')->index();")
        for c in ('entry_id','edit_id','deleted_id'): L.append(f"$t->unsignedBigInteger('{c}')->nullable(); // admins.id")
        L.append("$t->timestamps();"); L.append("$t->softDeletes();")
    else:
        L.append("$t->timestamps();")
    for col,ref,od in fks:
        L.append(f"$t->foreign('{col}', '{nm(table,[col],'fk')}')->references('id')->on('{ref}')->{'cascadeOnDelete' if od=='cascade' else 'restrictOnDelete'}();")
    if extra!='—':
        for x in split(extra):
            m=re.match(r'(unique|index)\((.*)\)',x)
            if m:
                cs=[y.strip() for y in m.group(2).split(',')]
                L.append(f"$t->{m.group(1)}([{', '.join(repr(y) for y in cs)}], '{nm(table,cs,'unique' if m.group(1)=='unique' else 'idx')}');")
            else:
                if x in [f[0] for f in fks]: continue  # FK already indexed
                L.append(f"$t->index('{x}', '{nm(table,[x],'idx')}');")
    body='\n            '.join(L)
    return f"""<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

// {batch}: {purpose}
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{{
    public function up(): void
    {{
        Schema::create('{table}', function (Blueprint $t) {{
            $t->id();
            {body}
        }});
    }}

    public function down(): void
    {{
        Schema::dropIfExists('{table}');
    }}
}};
"""
seq={}
for code,title,batch,tables in MOD:
    for t in tables:
        b=BNUM[batch]; seq[b]=seq.get(b,0)+1
        fn=f"2026_12_15_{b:02d}{seq[b]:04d}_create_{t[0]}_table.php"
        open(os.path.join(OUT,fn),'w').write(gen(t[0],t[1],t[2],t[3],batch))
print(seq)
