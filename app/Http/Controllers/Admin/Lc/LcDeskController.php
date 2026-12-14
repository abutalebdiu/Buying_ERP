<?php

namespace App\Http\Controllers\Admin\Lc;

use App\Http\Controllers\Controller;
use App\Lib\Audit;
use App\Support\Lc;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * LC Desk (design 7.11): export LCs that expire or must ship soon, back-to-back bills falling due
 * (Bangladesh Bank: paid at maturity even if the export money has not come), documents with the bank
 * and their discrepancies, bank limits and packing credit, and the banking rules the forms check.
 */
class LcDeskController extends Controller
{
    /** The banking rules, with their limits: key => [label, rule]. */
    public const SETTINGS = [
        'lc.bonded_exporter' => ['Bonded exporter (may open BTB LCs and take packing credit)', ['required', 'boolean']],
        'lc.btb_max_pct' => ['BTB limit, % of net FOB', ['required', 'numeric', 'min:1', 'max:100']],
        'lc.btb_max_usance_days' => ['Longest BTB usance (days)', ['required', 'integer', 'min:1', 'max:360']],
        'lc.presentation_days' => ['Days to present documents after shipment', ['required', 'integer', 'min:1', 'max:60']],
        'lc.warn_days' => ['Warn this many days ahead', ['required', 'integer', 'min:1', 'max:90']],
    ];

    public function desk()
    {
        $today = now()->startOfDay();
        $warn = $today->copy()->addDays(Lc::warnDays());

        $lcs = DB::table('lcs as l')->whereNull('l.deleted_at')->where('l.status', 'Active')
            ->leftJoin('users as b', 'b.id', '=', 'l.buyer_id')->leftJoin('users as f', 'f.id', '=', 'l.beneficiary_id')
            ->get(['l.*', DB::raw('coalesce(b.code, b.company_name, b.name) as buyer'), DB::raw('coalesce(f.code, f.company_name, f.name) as factory')])
            ->map(function ($l) {
                $t = Lc::terms($l);
                $l->cur_amount = $t['amount'];
                $l->cur_expires = $t['expires_on'];
                $l->cur_last_ship = $t['last_ship_on'];
                $l->drawn = Lc::drawn((int) $l->id);
                [$l->state, $l->state_label, $l->state_detail] = Lc::state($l);

                return $l;
            });
        $open = $lcs->whereNotIn('state', ['expired', 'drawn']);
        $watch = $open->filter(fn ($l) => ($l->cur_expires && Carbon::parse($l->cur_expires)->lte($warn))
            || ($l->cur_last_ship && Carbon::parse($l->cur_last_ship)->lte($warn)))->sortBy('cur_last_ship');

        $bills = DB::table('btb_acceptances as a')->join('btb_lcs as t', 't.id', '=', 'a.btb_lc_id')->whereNull('t.deleted_at')
            ->leftJoin('users as s', 's.id', '=', 't.supplier_id')->leftJoin('lcs as m', 'm.id', '=', 't.master_lc_id')
            ->whereNull('a.paid_on')->orderByRaw('a.maturity_on is null, a.maturity_on')->limit(200)
            ->get(['a.*', 't.btb_no', 't.currency_id', 't.exchange_rate', 'm.is_own', 't.sales_contract_id', DB::raw('coalesce(s.code, s.company_name, s.name) as supplier')])
            ->map(function ($a) {
                [$a->state, $a->state_label] = $a->accepted_on ? Lc::dueState($a->maturity_on) : ['waiting', __('Not accepted yet')];

                return $a;
            });

        $subs = DB::table('lc_document_submissions as d')->whereNull('d.deleted_at')->join('lcs as l', 'l.id', '=', 'd.lc_id')
            ->leftJoin('commercial_invoices as c', 'c.id', '=', 'd.commercial_invoice_id')
            ->where(fn ($q) => $q->whereNull('d.accepted_on')->orWhere('d.maturity_on', '>=', now()->subDays(30)->toDateString()))
            ->orderBy('d.submitted_on')->limit(200)
            ->get(['d.*', 'l.lc_no', 'l.is_own', 'c.code as ci'])
            ->map(function ($d) {
                $d->reply_by = Lc::addBankingDays($d->submitted_on, 5);
                $d->open_disc = DB::table('discrepancies')->where('lc_document_submission_id', $d->id)->whereNull('resolved_on')->count();
                [$d->state, $d->state_label] = $d->accepted_on ? Lc::dueState($d->maturity_on) : ['waiting', __('With the bank')];

                return $d;
            });

        $facilities = DB::table('bank_facilities')->whereNull('deleted_at')->where('status', 'Active')->orderBy('bank_name')->get()
            ->map(function ($f) {
                $f->used = Lc::facilityUsed((int) $f->id);

                return $f;
            });
        $loans = DB::table('export_loans as e')->whereNull('e.deleted_at')->whereColumn('e.adjusted_amount', '<', 'e.amount')
            ->leftJoin('lcs as l', 'l.id', '=', 'e.lc_id')->orderBy('e.due_on')->limit(200)
            ->get(['e.*', 'l.lc_no']);

        $totals = (object) [
            'own' => $open->where('is_own', 1)->count(),
            'factory' => $open->where('is_own', 0)->count(),
            'open_bdt' => $open->where('is_own', 1)->sum(fn ($l) => max(0, $l->cur_amount - $l->drawn) * (float) $l->exchange_rate),
            'watch' => $watch->count(),
            'expired' => $lcs->where('state', 'expired')->count(),
            'btb_due' => $bills->whereIn('state', ['due', 'overdue'])->sum(fn ($a) => (float) $a->amount * (float) $a->exchange_rate),
            'btb_overdue' => $bills->where('state', 'overdue')->count(),
            'at_bank' => $subs->whereNull('accepted_on')->count(),
            'disc' => $subs->sum('open_disc'),
            'pc' => (float) $loans->sum(fn ($e) => ((float) $e->amount - (float) $e->adjusted_amount) * (float) $e->exchange_rate),
            'pc_late' => $loans->filter(fn ($e) => $e->due_on && $e->due_on < $today->toDateString())->count(),
        ];

        $settings = collect(self::SETTINGS)->mapWithKeys(fn ($v, $k) => [$k => Lc::setting($k, '')]);

        return view('admin.lc.desk', compact('watch', 'bills', 'subs', 'facilities', 'loans', 'totals', 'settings'));
    }

    public function settings(Request $request)
    {
        $fields = collect(self::SETTINGS)->mapWithKeys(fn ($v, $k) => [str_replace('.', '_', $k) => $v]);
        $request->merge(['lc_bonded_exporter' => $request->boolean('lc_bonded_exporter') ? 1 : 0]);
        $data = $request->validate(
            $fields->map(fn ($v) => $v[1])->all(),
            [],
            $fields->map(fn ($v) => __($v[0]))->all()
        );
        foreach (self::SETTINGS as $key => [$label]) {
            $value = (string) (0 + $data[str_replace('.', '_', $key)]);
            $row = DB::table('settings')->where('key', $key)->first();
            if ($row && (string) $row->value === $value && ! $row->deleted_at) {
                continue;
            }
            if ($row) {
                DB::table('settings')->where('id', $row->id)->update(['value' => $value, 'deleted_at' => null, 'edit_id' => auth('admin')->id(), 'updated_at' => now()]);
            } else {
                $id = DB::table('settings')->insertGetId(['key' => $key, 'group' => 'lc', 'value' => $value, 'type' => $key === 'lc.bonded_exporter' ? 'boolean' : 'number', 'status' => 'Active', 'entry_id' => auth('admin')->id(), 'created_at' => now(), 'updated_at' => now()]);
                $row = DB::table('settings')->where('id', $id)->first();
            }
            // Who changed a banking rule, and from what, stays in the audit log.
            $model = (new class extends Model { protected $table = 'settings'; })->newFromBuilder((array) $row);
            Audit::record('updated', $model, ['key' => $key, 'value' => $row->value], ['key' => $key, 'value' => $value]);
        }

        return redirect()->route('admin.lc.desk')->withNotify([['success', __('Banking rules saved.')]]);
    }
}
