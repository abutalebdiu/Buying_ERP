<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Lib\Audit;
use App\Lib\FinancialYears;
use App\Support\Finance;
use App\Support\Posting;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Finance Desk (design 7.13, plan steps S47–S49): the export side's balances in the books, records that could not
 * post and why, posting-rule gaps, the months of the year with their locks, foreign balances to revalue at month
 * end (IAS 21), the export income and costs of the year, a balance check of the whole journal, and the settings.
 */
class FinanceDeskController extends Controller
{
    /** Which business model and money path each event is needed for, to find gaps in the rules. */
    private const NEEDED = [['agency', 'pass_through'], ['agency', 'commission_only'], ['direct', 'any']];

    public function desk(Request $request)
    {
        Finance::forget();
        $year = FinancialYears::current() ?? DB::table('financial_years')->orderByDesc('end_date')->first();
        $today = now()->toDateString();
        $on = $request->query('on');
        $on = $on && preg_match('/^\d{4}-\d{2}-\d{2}$/', $on) ? $on : date('Y-m-t', strtotime('last day of previous month'));

        $bal = fn (string $code) => Finance::ledgerBalance($code, $today);
        $totals = (object) [
            'export_receivable' => $bal('1121'),
            'commission_receivable' => $bal('1122'),
            'held' => -$bal('2116'),
            'factory_payable' => -$bal('2111'),
            'bank_debt' => -($bal('2112') + $bal('2190')),
            'freight_payable' => -$bal('2113'),
        ];

        $problems = Posting::problems(40);

        $gaps = [];
        foreach (Finance::EVENTS as $event => [$label]) {
            foreach (self::NEEDED as [$model, $path]) {
                if (! Finance::eventApplies($event, $model, $path)) {
                    continue;
                }
                $rule = Finance::rule($event, $model, $path);
                $missing = ! $rule ? __('no rule')
                    : ((! $rule->debit_ledger_id && ! Finance::blankSide($event, 'debit')) || (! $rule->credit_ledger_id && ! Finance::blankSide($event, 'credit')) ? __('a side has no ledger') : null);
                if ($missing) {
                    $gaps[] = (object) ['event' => $event, 'label' => $label, 'model' => Finance::MODELS[$model], 'path' => $model === 'agency' ? Finance::PATHS[$path] : '', 'why' => $missing];
                }
            }
        }

        $months = [];
        if ($year) {
            $locks = DB::table('period_locks as p')->leftJoin('admins as a', 'a.id', '=', 'p.locked_by')->whereNull('p.deleted_at')
                ->where('p.status', 'Active')->where('p.financial_year_id', $year->id)->get(['p.id', 'p.month', 'p.locked_at', 'a.name as by'])->keyBy('month');
            foreach (Finance::months($year) as [$month, $label, $from, $to]) {
                $entries = DB::table('journal_entries')->whereBetween('date', [$from, $to])->count();
                $months[] = (object) ['month' => $month, 'label' => $label, 'from' => $from, 'to' => $to, 'started' => $from <= $today,
                    'lock' => $locks[$month] ?? null, 'entries' => $entries];
            }
        }

        $foreign = Finance::setting('finance.fx_revaluation') === 'on' ? Finance::foreignBalances($on) : [];
        $revalued = DB::table('fx_revaluations')->whereNull('deleted_at')->where('status', 'Active')
            ->whereBetween('revalued_on', [date('Y-m-01', strtotime($on)), date('Y-m-t', strtotime($on))])
            ->get(['id', 'ledger_account_id', 'currency_id'])->keyBy(fn ($r) => $r->ledger_account_id.'-'.$r->currency_id);

        $from = $year ? substr((string) $year->start_date, 0, 10) : date('Y-01-01');
        $to = $year ? substr((string) $year->end_date, 0, 10) : date('Y-12-31');
        $profit = Finance::exportProfitLines($from, $to);

        [$debit, $credit] = Finance::journalTotals();
        $recent = DB::table('journal_entries')->where('source_type', 'like', 'erp.%')->orderByDesc('id')->limit(12)
            ->get(['id', 'entry_no', 'date', 'source_type', 'narration', 'total']);

        $settings = collect(Finance::SETTINGS)->mapWithKeys(fn ($v, $k) => [$k => Finance::setting($k)])->all();

        return view('admin.finance.desk', compact('year', 'on', 'totals', 'problems', 'gaps', 'months', 'foreign', 'revalued',
            'profit', 'debit', 'credit', 'recent', 'settings', 'from', 'to'));
    }

    /** Post every export record again, after a rule or setting changed. */
    public function repost()
    {
        $r = Posting::rebuild();
        $msg = __(':p entries posted or restated, :c cleared.', ['p' => $r['posted'], 'c' => $r['cleared']]);
        if ($r['problems']) {
            $msg .= ' '.__(':n records still need something (listed below).', ['n' => $r['problems']]);
        }
        if ($r['refused']) {
            $msg .= ' '.__(':n left as they stand (closed year or locked month): :w', ['n' => count($r['refused']), 'w' => implode('; ', array_slice($r['refused'], 0, 3))]);
        }

        return redirect()->route('admin.finance.desk')->withNotify([[$r['refused'] ? 'warning' : 'success', $msg]]);
    }

    public function settings(Request $request)
    {
        $fields = collect(Finance::SETTINGS)->mapWithKeys(fn ($v, $k) => [str_replace('.', '_', $k) => $v]);
        $data = $request->validate($fields->map(fn ($v) => $v[1])->all(), [], $fields->map(fn ($v) => __($v[0]))->all());
        $changed = [];
        foreach (Finance::SETTINGS as $key => [$label, $rules, $type]) {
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
                $id = DB::table('settings')->insertGetId(['key' => $key, 'group' => 'finance', 'value' => $value, 'type' => $type, 'status' => 'Active', 'entry_id' => auth('admin')->id(), 'created_at' => now(), 'updated_at' => now()]);
                $row = DB::table('settings')->where('id', $id)->first();
            }
            // Who changed a finance rule, and from what, stays in the audit log.
            $model = (new class extends Model { protected $table = 'settings'; })->newFromBuilder((array) $row);
            Audit::record('updated', $model, ['key' => $key, 'value' => $before], ['key' => $key, 'value' => $value]);
            $changed[] = $key;
        }
        Finance::forget();
        $msg = __('Finance settings saved.');
        if (in_array('finance.order_sales', $changed, true)) {
            $r = Posting::rebuildOrders();
            $msg .= ' '.__('Order entries restated.');
            if ($r['refused']) {
                $msg .= ' '.__(':n left as they stand (closed year or locked month).', ['n' => count($r['refused'])]);
            }
        }

        return redirect()->route('admin.finance.desk')->withNotify([['success', $msg]]);
    }

    /** An order's profit, for every confirmed order (S49). */
    public function orderProfit(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $orders = DB::table('orders as o')->leftJoin('users as b', 'b.id', '=', 'o.customer_id')->whereNotNull('o.confirmed_at')
            ->where(fn ($w) => $w->whereNull('o.status')->orWhere('o.status', '!=', 'Deleted'))
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('o.oid', 'like', "%$q%")->orWhere('b.code', 'like', "%$q%")->orWhere('b.name', 'like', "%$q%")))
            ->orderByDesc('o.id')->paginate(25, ['o.id', 'o.oid', 'o.business_model', 'o.money_path', 'o.currency_id', 'o.totalamount', DB::raw('coalesce(b.code, b.company_name, b.name) as buyer')])
            ->withQueryString();
        $rows = $orders->getCollection()->map(function ($o) {
            $p = Finance::orderProfit((int) $o->id);
            $o->earned = $p['earned'];
            $o->planned = $p['planned'];
            $o->actual = $p['actual'];
            $o->profit = $p['profit'];
            $o->margin = $p['margin'];

            return $o;
        });

        return view('admin.finance.order-profit', compact('orders', 'rows', 'q'));
    }

    /** Planned costs from the order's cost sheets into post costing. */
    public function fillCosting($order)
    {
        $made = Finance::fillPostCosting((int) $order);
        if (! $made && DB::table('orders')->where('id', $order)->value('business_model') !== 'direct') {
            return back()->withNotify([['info', __('A buying-house order\'s cost sheet is the factory\'s price, not our cost. Enter our own costs on this order by hand.')]]);
        }

        return back()->withNotify([[$made ? 'success' : 'info', $made ? __(':n cost heads added from the cost sheet. Enter the actual cost on each.', ['n' => $made])
            : __('Nothing to add: no cost sheet for this order\'s styles, or every cost head is already there.')]]);
    }
}
