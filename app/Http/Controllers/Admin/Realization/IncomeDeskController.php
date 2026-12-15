<?php

namespace App\Http\Controllers\Admin\Realization;

use App\Http\Controllers\Controller;
use App\Lib\Audit;
use App\Support\Export;
use App\Support\Income;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Commission Desk (design 7.12, D03 to D05): commission shipped but not billed, what buyers and factories owe us
 * by age, export money still to come against its EXP due date, money received but not yet shared out, what we owe
 * factories on pass-through orders, open buyer claims, and the income rule (on receipt, or at shipment by IFRS 15).
 */
class IncomeDeskController extends Controller
{
    /** The rules the desk sets: key => [label, validation, type]. */
    public const SETTINGS = [
        'commission.income_policy' => ['When commission counts as income', ['required', 'in:on_receipt,at_shipment'], 'string'],
        'commission.due_days' => ['Commission invoice due after (days)', ['required', 'integer', 'min:0', 'max:365'], 'number'],
        'commission.warn_above_pct' => ['Warn when a commission rate is above (%)', ['required', 'numeric', 'min:0', 'max:100'], 'number'],
        'commission.max_from_proceeds_pct' => ['Most commission taken from export money (% of invoice, 0 = no check)', ['required', 'numeric', 'min:0', 'max:100'], 'number'],
        'realization.warn_days' => ['Warn this many days ahead', ['required', 'integer', 'min:1', 'max:120'], 'number'],
    ];

    public function desk()
    {
        // Commission earned on shipped goods with no invoice yet, per shipment and order.
        $toBill = collect();
        $pairs = DB::table('shipments as s')->join('shipment_lines as l', 'l.shipment_id', '=', 's.id')
            ->join('order_details as d', 'd.id', '=', 'l.order_detail_id')->join('orders as o', 'o.id', '=', 'd.order_id')
            ->whereNull('s.deleted_at')->where('s.stage', 'shipped')->where('o.business_model', 'agency')->whereNotNull('o.confirmed_at')
            ->distinct()->get(['s.id as shipment_id', 's.code as shipment', 's.bl_date', 'o.id as order_id', 'o.oid', 'o.customer_id', 'o.money_path', 'o.currency_id', 'o.commission_agreement_id']);
        foreach ($pairs as $p) {
            $amount = array_sum(array_column(Income::shipmentLines((int) $p->order_id, (int) $p->shipment_id), 2));
            $billed = (float) DB::table('commission_invoices')->whereNull('deleted_at')->where('status', 'Active')
                ->where('order_id', $p->order_id)->where('shipment_id', $p->shipment_id)->sum('amount');
            if ($amount - $billed > 0.005) {
                $agreed = $p->commission_agreement_id ? DB::table('commission_agreements')->where('id', $p->commission_agreement_id)->value('payer') : null;
                $p->payer_id = $p->money_path === 'pass_through' || $agreed !== 'factory' ? $p->customer_id : null;
                $p->amount = round($amount - $billed, 4);
                $toBill->push($p);
            }
        }

        $invoices = DB::table('commission_invoices as i')->whereNull('i.deleted_at')->where('i.status', 'Active')
            ->leftJoin('users as u', 'u.id', '=', 'i.payer_id')->orderBy('i.due_on')
            ->get(['i.*', DB::raw('coalesce(u.code, u.company_name, u.name) as payer')])
            ->map(function ($i) {
                $i->open = Income::invoiceOpen($i);
                [$i->state, $i->state_label] = Income::invoiceState($i);

                return $i;
            })->filter(fn ($i) => $i->open > 0.005)->values();
        $ageing = Income::ageing();

        $toCome = Income::moneyToCome(200)->map(function ($c) {
            $exp = DB::table('exp_forms')->whereNull('deleted_at')->where('commercial_invoice_id', $c->id)->first();
            [$c->state, $c->state_label, $c->color] = $exp ? Export::expState($exp) : ['none', __('No EXP form'), 'secondary'];
            $c->ours = Income::ciIsOurs($c);

            return $c;
        });

        $unshared = DB::table('realizations as r')->whereNull('r.deleted_at')->join('commercial_invoices as c', 'c.id', '=', 'r.commercial_invoice_id')
            ->orderBy('r.value_on')->limit(200)->get(['r.*', 'c.code as ci', 'c.lc_id', 'c.sales_contract_id', 'c.shipment_id'])
            ->filter(fn ($r) => Income::ciIsOurs((object) ['lc_id' => $r->lc_id, 'sales_contract_id' => $r->sales_contract_id, 'shipment_id' => $r->shipment_id]))
            ->map(function ($r) {
                $r->left = round(Income::net($r) - Income::distributed((int) $r->id), 4);

                return $r;
            })->filter(fn ($r) => $r->left > 0.005)->values();

        $payables = DB::table('factory_payables as p')->whereNull('p.deleted_at')->where('p.status', 'Active')
            ->leftJoin('users as f', 'f.id', '=', 'p.factory_id')->leftJoin('orders as o', 'o.id', '=', 'p.order_id')
            ->orderByRaw('p.due_on is null, p.due_on')->limit(200)
            ->get(['p.*', 'o.oid', DB::raw('coalesce(f.code, f.company_name, f.name) as factory')])
            ->map(function ($p) {
                $p->open = Income::payableSettled($p)['open'];

                return $p;
            })->filter(fn ($p) => $p->open > 0.005)->values();

        $claims = DB::table('buyer_claims as c')->whereNull('c.deleted_at')->whereIn('c.stage', ['open', 'agreed'])
            ->leftJoin('users as b', 'b.id', '=', 'c.buyer_id')->leftJoin('orders as o', 'o.id', '=', 'c.order_id')
            ->orderBy('c.claimed_on')->limit(200)
            ->get(['c.*', 'o.oid', DB::raw('coalesce(b.code, b.company_name, b.name) as buyer')])
            ->map(function ($c) {
                $c->recovered = Income::recovered((int) $c->id);

                return $c;
            });

        $totals = (object) [
            'to_bill' => $toBill->sum(fn ($p) => $p->amount * (float) DB::table('orders')->where('id', $p->order_id)->value('exchange_rate')),
            'to_bill_n' => $toBill->count(),
            'open_bdt' => $invoices->sum(fn ($i) => $i->open * (float) $i->exchange_rate),
            'overdue' => $invoices->where('state', 'overdue')->count(),
            'to_come_bdt' => $toCome->where('ours', true)->sum(fn ($c) => $c->open * (float) DB::table('commercial_invoices')->where('id', $c->id)->value('exchange_rate')),
            'to_come_late' => $toCome->where('state', 'repatriation_overdue')->count(),
            'unshared_bdt' => $unshared->sum(fn ($r) => $r->left * (float) $r->exchange_rate),
            'payable_bdt' => $payables->sum(fn ($p) => $p->open * (float) $p->exchange_rate),
            'claims' => $claims->count(),
        ];

        $settings = collect(self::SETTINGS)->mapWithKeys(fn ($v, $k) => [$k => Income::setting($k, $k === 'commission.income_policy' ? 'on_receipt' : (in_array($k, ['commission.warn_above_pct', 'commission.max_from_proceeds_pct'], true) ? 5 : 30))]);

        return view('admin.realization.desk', compact('toBill', 'invoices', 'ageing', 'toCome', 'unshared', 'payables', 'claims', 'totals', 'settings'));
    }

    public function settings(Request $request)
    {
        // A form opened before the export-money limit was added has no such field: keep the saved limit.
        $request->mergeIfMissing(['commission_max_from_proceeds_pct' => Income::setting('commission.max_from_proceeds_pct', 5)]);
        $fields = collect(self::SETTINGS)->mapWithKeys(fn ($v, $k) => [str_replace('.', '_', $k) => $v]);
        $data = $request->validate($fields->map(fn ($v) => $v[1])->all(), [], $fields->map(fn ($v) => __($v[0]))->all());
        $changed = [];
        foreach (self::SETTINGS as $key => [$label, $rules, $type]) {
            $value = (string) $data[str_replace('.', '_', $key)];
            $value = $type === 'number' ? (string) (0 + $value) : $value;
            $row = DB::table('settings')->where('key', $key)->first();
            if ($row && (string) $row->value === $value && ! $row->deleted_at) {
                continue;
            }
            $before = $row?->value;
            if ($row) {
                DB::table('settings')->where('id', $row->id)->update(['value' => $value, 'deleted_at' => null, 'edit_id' => auth('admin')->id(), 'updated_at' => now()]);
            } else {
                $id = DB::table('settings')->insertGetId(['key' => $key, 'group' => explode('.', $key)[0], 'value' => $value, 'type' => $type, 'status' => 'Active', 'entry_id' => auth('admin')->id(), 'created_at' => now(), 'updated_at' => now()]);
                $row = DB::table('settings')->where('id', $id)->first();
            }
            // Who changed an income rule, and from what, stays in the audit log.
            $model = (new class extends Model { protected $table = 'settings'; })->newFromBuilder((array) $row);
            Audit::record('updated', $model, ['key' => $key, 'value' => $before], ['key' => $key, 'value' => $value]);
            $changed[] = $key;
        }

        $msg = __('Commission rules saved.');
        // The income rule decides how commission posts (D05): restate the export entries under the new one.
        if (in_array('commission.income_policy', $changed, true)) {
            $r = \App\Support\Posting::rebuild();
            $msg .= ' '.__('Journal entries restated: :p.', ['p' => $r['posted']]);
            if ($r['refused']) {
                $msg .= ' '.__(':n left as they stand (closed year or locked month).', ['n' => count($r['refused'])]);
            }
        }

        return redirect()->route('admin.income.desk')->withNotify([['success', $msg]]);
    }
}
