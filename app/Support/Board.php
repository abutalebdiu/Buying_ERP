<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The management dashboard (design 7.16, plan step S52): one page with a tab for management, merchandising,
 * commercial and accounts, each shown only to users who may open the screens behind it; KPI targets against
 * actual; saved views of report pages; reports sent by email on a schedule.
 *
 * Money is in taka (BDT): an order's value is its base total, a shipment's is its FOB value at the order's rate,
 * an invoice's or a bill's open part at its own rate. Nothing here writes to the books.
 */
class Board
{
    public const SETTINGS = [
        'dashboard.home' => ['Page that opens after sign-in', ['required', 'in:classic,management'], 'text', 'management'],
    ];

    public const HOMES = ['classic' => 'The old dashboard (sales, stock, accounts)', 'management' => 'The owner and management dashboard'];

    /** Tab => [label, icon, routes: the user sees the tab when they may open any of these]. */
    public const TABS = [
        'owner' => ['Overview', 'bi bi-house-door', ['admin.board.index']],
        'management' => ['Management', 'bi bi-speedometer2', ['admin.board.index']],
        'merchandising' => ['Merchandising', 'bi bi-bag', ['admin.ordermerch.index', 'admin.ordermerch.show']],
        'commercial' => ['Commercial', 'bi bi-bank', ['admin.lc.desk', 'admin.commercial.desk']],
        'accounts' => ['Accounts', 'bi bi-journal-text', ['admin.finance.desk', 'admin.treasury.desk', 'admin.income.desk']],
    ];

    /** KPI code => [label, kind: money|count|pct, whether a branch can be chosen]. */
    public const KPIS = [
        'orders_value' => ['Orders confirmed (BDT)', 'money', true],
        'orders_count' => ['Orders confirmed (number)', 'count', true],
        'shipped_value' => ['Goods shipped (BDT)', 'money', true],
        'on_time_pct' => ['Shipments on time (%)', 'pct', true],
        'qc_pass_pct' => ['Final inspections passed (%)', 'pct', false],
        'commission_received' => ['Commission received (BDT)', 'money', false],
        'export_money' => ['Export money received (BDT)', 'money', false],
    ];

    /** Report code => [label, what it holds]. Sent by email on a schedule. */
    public const MAIL_REPORTS = [
        'management' => ['Management summary', 'Orders, shipments, money received, cash and KPI targets for this month'],
        'shipments' => ['Shipments due and late', 'Shipments planned in the next 14 days and those past their ETD'],
        'receivables' => ['Money to receive', 'Open commission invoices and export money still to come'],
        'commercial' => ['LCs, BTB bills and EXP forms', 'LCs expiring, BTB bills falling due, EXP forms to submit'],
        'merchandising' => ['Late work in merchandising', 'Late T&A tasks, samples due, open CAPAs'],
        'attention' => ['Needs attention', 'Every line of the dashboard\'s Needs Attention list, with approvals waiting by kind'],
    ];

    public const FREQUENCIES = ['daily' => 'Every day', 'weekly' => 'Every week', 'monthly' => 'Every month'];

    public const WEEKDAYS = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];

    /** Pages whose filters can be saved as a named view: route name (without "admin.") => label. */
    public const VIEWS = [
        'board.index' => 'Management Dashboard',
        'budgetdesk.report' => 'Budget vs Actual',
        'hrdesk.custody' => 'Who Holds Which Asset',
        'auditlog.index' => 'Audit Log',
        'auditlog.logins' => 'Login History',
        'ordermerch.index' => 'Order Board',
        'integrationlog.index' => 'Integration Log',
    ];

    /** Query keys a saved view may keep (filters only; never a page number or a token). */
    public const VIEW_KEYS = ['tab', 'month', 'branch_id', 'year', 'financial_year_id', 'budget_id', 'upto', 'cost_center_id', 'department_id',
        'employee_id', 'search', 'start_date', 'end_date', 'event', 'actor', 'model', 'guard', 'status', 'stage', 'buyer_id', 'factory_id',
        'merchandiser_id', 'service', 'direction', 'per_page', 'order_status', 'customer_id'];

    public static function setting(string $key)
    {
        $default = self::SETTINGS[$key][3] ?? null;
        if (! Schema::hasTable('settings')) {
            return $default;
        }
        $v = DB::table('settings')->whereNull('deleted_at')->where('key', $key)->value('value');

        return $v === null || $v === '' ? $default : $v;
    }

    public static function kpiLabel(?string $code): string
    {
        return __(self::KPIS[$code][0] ?? (string) $code);
    }

    /** @return string[] the tabs this user may see */
    public static function tabs(): array
    {
        return array_keys(array_filter(self::TABS, fn ($t) => adminCan(...$t[2])));
    }

    /* ------------------------------------------------------------------ periods and KPIs */

    /** "2026", "2026-Q3" or "2026-07" to [from, to, label], or null when it is none of these. */
    public static function period(?string $p): ?array
    {
        $p = strtoupper(trim((string) $p));
        if (preg_match('/^(20\d{2})$/', $p, $m)) {
            return [Carbon::create((int) $m[1], 1, 1)->toDateString(), Carbon::create((int) $m[1], 12, 31)->toDateString(), $m[1]];
        }
        if (preg_match('/^(20\d{2})-Q([1-4])$/', $p, $m)) {
            $from = Carbon::create((int) $m[1], ((int) $m[2] - 1) * 3 + 1, 1);

            return [$from->toDateString(), $from->copy()->addMonths(2)->endOfMonth()->toDateString(), $m[1] . ' Q' . $m[2]];
        }
        if (preg_match('/^(20\d{2})-(0[1-9]|1[0-2])$/', $p, $m)) {
            $from = Carbon::create((int) $m[1], (int) $m[2], 1);

            return [$from->toDateString(), $from->copy()->endOfMonth()->toDateString(), $from->format('M Y')];
        }

        return null;
    }

    public static function kpiActual(string $code, string $from, string $to, ?int $branchId = null): ?float
    {
        $orders = fn () => DB::table('orders')->whereNull('deleted_at')->whereNotNull('confirmed_at')
            ->where(fn ($q) => $q->whereNull('order_status')->orWhere('order_status', '!=', 'Cancelled'))
            ->whereBetween(DB::raw('date(confirmed_at)'), [$from, $to])->when($branchId, fn ($q) => $q->where('branch_id', $branchId));

        return match ($code) {
            'orders_value' => round((float) $orders()->sum('base_total'), 2),
            'orders_count' => (float) $orders()->count(),
            'shipped_value' => self::shippedValue($from, $to, $branchId),
            'on_time_pct' => self::onTimePct($from, $to, $branchId),
            'qc_pass_pct' => self::qcPassPct($from, $to),
            'commission_received' => round((float) DB::table('commission_receipts')->whereNull('deleted_at')->where('status', 'Active')
                ->whereBetween('received_on', [$from, $to])->sum('base_amount'), 2),
            'export_money' => round((float) DB::table('realizations')->whereNull('deleted_at')->whereBetween('value_on', [$from, $to])->sum('base_amount'), 2),
            default => null,
        };
    }

    /** The date a shipment counts as shipped: the B/L date, else the day it was marked shipped. */
    private static function shippedDate(): string
    {
        return 'coalesce(s.bl_date, date(s.shipped_at))';
    }

    private static function shippedLines(string $from, string $to, ?int $branchId)
    {
        return DB::table('shipments as s')->join('shipment_lines as l', 'l.shipment_id', '=', 's.id')
            ->join('order_details as d', 'd.id', '=', 'l.order_detail_id')->join('orders as o', 'o.id', '=', 'd.order_id')
            ->whereNull('s.deleted_at')->where('s.stage', 'shipped')
            ->whereBetween(DB::raw(self::shippedDate()), [$from, $to])->when($branchId, fn ($q) => $q->where('o.branch_id', $branchId));
    }

    public static function shippedValue(string $from, string $to, ?int $branchId = null): float
    {
        return round((float) self::shippedLines($from, $to, $branchId)->sum(DB::raw('l.fob_value * coalesce(nullif(o.exchange_rate, 0), 1)')), 2);
    }

    /** Shipped shipments whose date was on or before the latest ETD of the deliveries on them; null when none can be judged. */
    public static function onTimePct(string $from, string $to, ?int $branchId = null): ?float
    {
        $rows = self::shippedLines($from, $to, $branchId)->join('order_deliveries as od', 'od.id', '=', 'l.order_delivery_id')
            ->whereNotNull('od.etd')->groupBy('s.id')
            ->get(['s.id', DB::raw('max(' . self::shippedDate() . ') as shipped_on'), DB::raw('max(od.etd) as due_on')]);
        if ($rows->isEmpty()) {
            return null;
        }

        return round($rows->filter(fn ($r) => $r->shipped_on <= $r->due_on)->count() / $rows->count() * 100, 1);
    }

    public static function qcPassPct(string $from, string $to): ?float
    {
        $done = DB::table('inspections')->whereNull('deleted_at')->where('type', 'final')->whereIn('result', ['pass', 'fail'])
            ->whereBetween('inspected_on', [$from, $to]);
        $all = (clone $done)->count();

        return $all ? round((clone $done)->where('result', 'pass')->count() / $all * 100, 1) : null;
    }

    /** The target for a KPI covering a month: the month's own, else its quarter's, else its year's. */
    public static function targetFor(string $code, string $month, ?int $branchId): ?object
    {
        $c = Carbon::parse($month . '-01');
        foreach ([$c->format('Y-m'), $c->year . '-Q' . $c->quarter, (string) $c->year] as $period) {
            $t = DB::table('kpi_targets')->whereNull('deleted_at')->where('status', 'Active')->where('kpi_code', $code)->where('period', $period)
                ->where(fn ($q) => $branchId ? $q->where('branch_id', $branchId) : $q->whereNull('branch_id'))->first();
            if ($t) {
                return $t;
            }
        }

        return null;
    }

    /** One row per KPI with a target covering the month: label, period, target, actual, achieved %. */
    public static function kpiRows(string $month, ?int $branchId): array
    {
        $rows = [];
        foreach (self::KPIS as $code => [$label, $kind, $byBranch]) {
            $t = self::targetFor($code, $month, $byBranch ? $branchId : null);
            if (! $t) {
                continue;
            }
            [$from, $to, $periodLabel] = self::period($t->period);
            $actual = self::kpiActual($code, $from, $to, $byBranch ? $branchId : null);
            $target = (float) $t->target;
            $rows[] = (object) [
                'code' => $code, 'label' => $label, 'kind' => $kind, 'period' => $periodLabel, 'target' => $target, 'actual' => $actual,
                'pct' => $actual !== null && $target > 0 ? round($actual / $target * 100, 1) : null,
                'partial' => $to >= now()->toDateString(),
            ];
        }

        return $rows;
    }

    /* ------------------------------------------------------------------ the tabs */

    public static function management(string $month, ?int $branchId): array
    {
        [$from, $to] = self::period($month);
        $today = now()->toDateString();
        $orders = DB::table('orders')->whereNull('orders.deleted_at')->when($branchId, fn ($q) => $q->where('orders.branch_id', $branchId));
        $confirmed = (clone $orders)->whereNotNull('confirmed_at')->where(fn ($q) => $q->whereNull('order_status')->orWhere('order_status', '!=', 'Cancelled'))
            ->whereBetween(DB::raw('date(confirmed_at)'), [$from, $to]);
        $open = (clone $orders)->whereIn('order_status', ['Confirmed', 'In production']);

        $drafts = DB::table('shipments as s')->whereNull('s.deleted_at')->where('s.stage', 'draft')
            ->when($branchId, fn ($q) => $q->whereExists(fn ($e) => $e->from('shipment_lines as l')->join('order_details as d', 'd.id', '=', 'l.order_detail_id')
                ->join('orders as o', 'o.id', '=', 'd.order_id')->whereColumn('l.shipment_id', 's.id')->where('o.branch_id', $branchId)));

        $invoices = self::openInvoices();
        $positions = collect(Treasury::positions());

        $cards = [
            'orders' => ['n' => (clone $confirmed)->count(), 'bdt' => round((float) (clone $confirmed)->sum('base_total'), 2)],
            'open' => ['n' => (clone $open)->count(), 'bdt' => round((float) (clone $open)->sum('base_total'), 2)],
            'shipped' => ['n' => self::shippedLines($from, $to, $branchId)->distinct()->count('s.id'), 'bdt' => self::shippedValue($from, $to, $branchId)],
            'due' => ['n' => (clone $drafts)->whereBetween('s.etd', [$today, now()->addDays(14)->toDateString()])->count(),
                'late' => (clone $drafts)->where('s.etd', '<', $today)->count()],
            'receivable' => ['bdt' => round($invoices->sum('open_bdt'), 2), 'overdue_bdt' => round($invoices->where('overdue', true)->sum('open_bdt'), 2),
                'overdue_n' => $invoices->where('overdue', true)->count()],
            'received' => ['commission' => self::kpiActual('commission_received', $from, $to), 'export' => self::kpiActual('export_money', $from, $to)],
            'cash' => ['bdt' => round($positions->sum('value'), 2), 'n' => $positions->count()],
        ];

        // Last 12 months: orders confirmed and goods shipped, in taka.
        $trend = ['labels' => [], 'orders' => [], 'shipped' => []];
        $end = Carbon::parse($from);
        for ($i = 11; $i >= 0; $i--) {
            $m = $end->copy()->subMonths($i);
            [$f, $t] = [$m->copy()->startOfMonth()->toDateString(), $m->copy()->endOfMonth()->toDateString()];
            $trend['labels'][] = $m->format('M y');
            $trend['orders'][] = self::kpiActual('orders_value', $f, $t, $branchId);
            $trend['shipped'][] = self::shippedValue($f, $t, $branchId);
        }

        $yearFrom = Carbon::parse($from)->startOfYear()->toDateString();
        $buyers = (clone $orders)->whereNotNull('orders.confirmed_at')->where(fn ($q) => $q->whereNull('orders.order_status')->orWhere('orders.order_status', '!=', 'Cancelled'))
            ->whereBetween(DB::raw('date(orders.confirmed_at)'), [$yearFrom, $to])->join('users as u', 'u.id', '=', 'orders.customer_id')
            ->groupBy('orders.customer_id', 'u.code', 'u.company_name', 'u.name')
            ->orderByDesc(DB::raw('sum(orders.base_total)'))->limit(5)
            ->get([DB::raw('coalesce(u.company_name, u.name) as buyer'), 'u.code', DB::raw('count(*) as n'), DB::raw('sum(orders.base_total) as bdt')]);

        return ['cards' => $cards, 'kpis' => self::kpiRows($month, $branchId), 'trend' => $trend, 'buyers' => $buyers];
    }

    /**
     * The owner's first screen: money in and out, what is owed both ways, the order book, shipments,
     * and a short list of things that need someone today. Every figure is in taka (BDT).
     */
    public static function owner(string $month, ?int $branchId): array
    {
        [$from, $to] = self::period($month);
        $today = now()->toDateString();
        $in30 = now()->addDays(30)->toDateString();
        $in7 = now()->addDays(7)->toDateString();
        $mg = self::management($month, $branchId);
        $c = $mg['cards'];
        $acc = self::accounts();
        $com = self::commercial();

        // Due to pay in the next 30 days (and anything already past due): BTB bills and factory payables.
        $btb30 = round((float) DB::table('btb_acceptances as a')->join('btb_lcs as t', 't.id', '=', 'a.btb_lc_id')->whereNull('t.deleted_at')
            ->whereNull('a.paid_on')->whereNotNull('a.accepted_on')->where('a.maturity_on', '<=', $in30)->sum(DB::raw('a.amount * t.exchange_rate')), 2);
        $btb7 = DB::table('btb_acceptances as a')->join('btb_lcs as t', 't.id', '=', 'a.btb_lc_id')->whereNull('t.deleted_at')
            ->whereNull('a.paid_on')->whereNotNull('a.accepted_on')->where('a.maturity_on', '<=', $in7)->count();
        $fp30 = DB::table('factory_payables')->whereNull('deleted_at')->where('status', 'Active')->whereNotNull('due_on')->where('due_on', '<=', $in30)->get()
            ->sum(fn ($p) => Income::payableSettled($p)['open'] * (float) $p->exchange_rate);

        $in = (float) ($c['received']['commission'] ?? 0) + (float) ($c['received']['export'] ?? 0);

        $cards = [
            'in' => ['bdt' => round($in, 2), 'commission' => (float) $c['received']['commission'], 'export' => (float) $c['received']['export']],
            'receivable' => $c['receivable'] + ['to_come' => $acc['to_come_bdt']],
            'payable' => ['bdt' => round($btb30 + $fp30, 2), 'btb' => $btb30, 'factory' => round($fp30, 2)],
            'cash' => $c['cash'],
            'open' => $c['open'],
            'orders' => $c['orders'],
            'due' => $c['due'],
        ];

        // Things that need someone. Each line: [label, count, colour, route, route params]. Only lines with a count show.
        $capaLate = DB::table('capas')->whereNull('deleted_at')->whereNull('closed_on')->whereNotNull('due_on')->where('due_on', '<', $today)->count();
        $capaOpen = DB::table('capas')->whereNull('deleted_at')->whereNull('closed_on')->count();
        $discrepant = DB::table('discrepancies as x')->join('lc_document_submissions as d', 'd.id', '=', 'x.lc_document_submission_id')
            ->whereNull('d.deleted_at')->whereNull('x.resolved_on')->distinct()->count('d.id');
        $mer = self::merchandising($branchId);
        $soonHr = now()->addDays(\App\Support\Hr::alertDays())->toDateString();
        $papers = DB::table('vehicles')->whereNull('deleted_at')->where('status', 'Active')->where(function ($w) use ($soonHr) {
            foreach (['fitness_expires_on', 'tax_token_expires_on', 'insurance_expires_on', 'route_permit_expires_on'] as $col) {
                $w->orWhere($col, '<=', $soonHr);
            }
        })->count();
        $poLate = DB::table('factory_pos as p')->join('orders as o', 'o.id', '=', 'p.order_id')->whereNull('p.deleted_at')->whereNull('o.deleted_at')
            ->where('p.stage', 'issued')->whereNotNull('p.ship_on')->where('p.ship_on', '<', $today)
            ->when($branchId, fn ($q) => $q->where('o.branch_id', $branchId))->count();
        $mine = auth('admin')->check() ? Approvals::count((int) auth('admin')->id()) : 0;
        $attention = [
            ['Waiting for your approval', $mine, 'danger', 'admin.myapprovals.index', []],
            ['Shipments past their ETD and not shipped', $c['due']['late'], 'danger', 'admin.shipment.index', []],
            ['T&A tasks past their planned date', $mer['ta_n'], 'danger', 'admin.tatask.index', []],
            ['Factory POs past their ship date', $poLate, 'warning', 'admin.factorypo.index', []],
            ['Samples due within 14 days and not sent', $mer['samples_n'], 'warning', 'admin.sample.index', []],
            ['EXP forms late to the bank', $com['exp_submit_late'], 'danger', 'admin.expform.index', []],
            ['EXP forms with export money overdue', $com['exp_money_late'], 'danger', 'admin.expform.index', []],
            ['EXP forms due to the bank soon', $com['exps']->where('state', 'due_soon')->count(), 'warning', 'admin.expform.index', []],
            ['LCs near expiry or last shipment date', $com['lcs']->count(), 'warning', 'admin.lc.desk', []],
            ['BTB bills to pay within 7 days', $btb7, 'warning', 'admin.btbacceptance.index', []],
            ['Commission invoices overdue', $c['receivable']['overdue_n'], 'danger', 'admin.commissioninvoice.index', []],
            ['Bank documents with open discrepancies', $discrepant, 'danger', 'admin.lcdocumentsubmission.index', []],
            ['CAPAs past their due date', $capaLate, 'danger', 'admin.capa.index', []],
            ['CAPAs still open', $capaOpen - $capaLate, 'info', 'admin.capa.index', []],
            ['Budget lines over budget', $acc['budget']->over ?? 0, 'warning', 'admin.budget.index', []],
            ['Vehicles with papers expired or expiring', $papers, 'warning', 'admin.vehicle.index', []],
        ];
        $attention = array_values(array_filter($attention, fn ($a) => $a[1] > 0));

        // Last 12 months: money into and out of the bank and cash books (transfers between our own accounts left out),
        // and commission received.
        $cashLedgers = DB::table('accounts')->whereNull('deleted_at')->whereNotNull('ledger_account_id')->pluck('ledger_account_id')->all();
        $flow = ['labels' => [], 'in' => [], 'out' => [], 'commission' => []];
        $end = Carbon::parse($from);
        for ($i = 11; $i >= 0; $i--) {
            $m = $end->copy()->subMonths($i);
            [$f, $t] = [$m->copy()->startOfMonth()->toDateString(), $m->copy()->endOfMonth()->toDateString()];
            $q = DB::table('journal_lines as l')->join('journal_entries as e', 'e.id', '=', 'l.journal_entry_id')
                ->whereIn('l.ledger_account_id', $cashLedgers ?: [0])->whereBetween('e.date', [$f, $t])
                ->whereExists(fn ($x) => $x->from('journal_lines as o')->whereColumn('o.journal_entry_id', 'e.id')->whereNotIn('o.ledger_account_id', $cashLedgers ?: [0]));
            $flow['labels'][] = $m->format('M y');
            $flow['in'][] = round((float) (clone $q)->sum('l.debit'), 2);
            $flow['out'][] = round((float) (clone $q)->sum('l.credit'), 2);
            $flow['commission'][] = (float) self::kpiActual('commission_received', $f, $t);
        }

        // Factories: shipments on time over the last 12 months, by the factory on the order line.
        $yearAgo = now()->subYear()->toDateString();
        // The due date is the delivery's ETD, else the ship date on the order line.
        $due = 'coalesce(od.etd, d.ship_on)';
        $factories = self::shippedLines($yearAgo, $today, $branchId)->leftJoin('order_deliveries as od', 'od.id', '=', 'l.order_delivery_id')
            ->whereNotNull(DB::raw($due))->whereNotNull('d.factory_id')->join('users as f', 'f.id', '=', 'd.factory_id')
            ->groupBy('d.factory_id', 's.id', 'f.code', 'f.company_name', 'f.name')
            ->get(['d.factory_id', DB::raw('coalesce(f.company_name, f.name) as factory'), 'f.code',
                DB::raw('max(' . self::shippedDate() . ') as shipped_on'), DB::raw('max(' . $due . ') as due_on')])
            ->groupBy('factory_id')->map(function ($rows) {
                $first = $rows->first();
                $on = $rows->filter(fn ($r) => $r->shipped_on <= $r->due_on)->count();

                return (object) ['factory' => $first->factory, 'code' => $first->code, 'n' => $rows->count(), 'on' => $on,
                    'pct' => round($on / $rows->count() * 100, 1)];
            })->sortByDesc('n')->take(6)->values();

        return ['cards' => $cards, 'attention' => $attention, 'flow' => $flow, 'buyers' => $mg['buyers'], 'factories' => $factories,
            'budget' => $acc['budget'], 'bank_n' => $com['bank_n'], 'bank_bdt' => $com['bank_bdt']];
    }

    public static function merchandising(?int $branchId): array
    {
        $today = now()->toDateString();
        $soon = now()->addDays(14)->toDateString();
        $byBranch = fn ($q, $col = 'o.branch_id') => $branchId ? $q->where($col, $branchId) : $q;

        $status = DB::table('orders')->whereNull('deleted_at')->whereNotNull('order_status')->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->groupBy('order_status')->pluck(DB::raw('count(*)'), 'order_status');

        $taLate = $byBranch(DB::table('ta_tasks as t')->join('orders as o', 'o.id', '=', 't.order_id')->whereNull('t.deleted_at')->whereNull('o.deleted_at')
            ->whereNull('t.actual_on')->where('t.planned_on', '<', $today)->whereNotIn('o.order_status', ['Closed', 'Cancelled', 'Shipped']));
        $samples = DB::table('samples as s')->leftJoin('styles as st', 'st.id', '=', 's.style_id')->whereNull('s.deleted_at')->whereNull('s.sent_on')
            ->whereNotNull('s.required_on')->where('s.required_on', '<=', $soon);
        $capas = DB::table('capas as c')->join('inspections as i', 'i.id', '=', 'c.inspection_id')->leftJoin('orders as o', 'o.id', '=', 'i.order_id')
            ->whereNull('c.deleted_at')->whereNull('c.closed_on');
        $from30 = now()->subDays(30)->toDateString();
        $finals = DB::table('inspections')->whereNull('deleted_at')->where('type', 'final')->whereIn('result', ['pass', 'fail'])->where('inspected_on', '>=', $from30);
        $pos = $byBranch(DB::table('factory_pos as p')->join('orders as o', 'o.id', '=', 'p.order_id')->whereNull('p.deleted_at')->where('p.stage', 'issued'));

        return [
            'status' => $status,
            'ta_n' => (clone $taLate)->count(),
            'ta' => (clone $taLate)->orderBy('t.planned_on')->limit(10)->get(['t.id', 't.name', 't.planned_on', 'o.id as order_id', 'o.oid', 'o.po_number']),
            'samples_n' => (clone $samples)->count(),
            'samples' => (clone $samples)->orderBy('s.required_on')->limit(10)->get(['s.id', 's.code', 's.required_on', 'st.style_no as style']),
            'capa_n' => (clone $capas)->count(),
            'capa_late' => (clone $capas)->where('c.due_on', '<', $today)->count(),
            'capas' => (clone $capas)->orderByRaw('c.due_on is null, c.due_on')->limit(10)->get(['c.id', 'c.action', 'c.due_on', 'i.code as inspection', 'o.oid']),
            'qc' => ['all' => (clone $finals)->count(), 'pass' => (clone $finals)->where('result', 'pass')->count()],
            'po_n' => (clone $pos)->count(),
            'po_bdt' => round((float) (clone $pos)->sum('p.base_total'), 2),
        ];
    }

    public static function commercial(): array
    {
        $warn = now()->addDays(max(1, Lc::warnDays()))->toDateString();
        $soon = now()->addDays(30)->toDateString();

        $exps = DB::table('exp_forms as e')->whereNull('e.deleted_at')->leftJoin('shipments as s', 's.id', '=', 'e.shipment_id')
            ->orderBy('e.id')->limit(500)->get(['e.*', 's.code as shipment'])
            ->map(function ($e) {
                [$e->state, $e->state_label, $e->color] = Export::expState($e);

                return $e;
            })->whereIn('state', ['overdue', 'due_soon', 'repatriation_overdue', 'repatriation_due'])->values();

        $lcs = DB::table('lcs as l')->whereNull('l.deleted_at')->where('l.status', 'Active')->leftJoin('users as b', 'b.id', '=', 'l.buyer_id')
            ->get(['l.*', DB::raw('coalesce(b.code, b.company_name, b.name) as buyer')])
            ->map(function ($l) {
                $t = Lc::terms($l);
                $l->cur_amount = $t['amount'];
                $l->cur_expires = $t['expires_on'];
                $l->cur_last_ship = $t['last_ship_on'];
                [$l->state, $l->state_label] = Lc::state($l);

                return $l;
            })->whereNotIn('state', ['expired', 'drawn'])
            ->filter(fn ($l) => ($l->cur_expires && $l->cur_expires <= $warn) || ($l->cur_last_ship && $l->cur_last_ship <= $warn))
            ->sortBy('cur_last_ship')->values();

        $bills = DB::table('btb_acceptances as a')->join('btb_lcs as t', 't.id', '=', 'a.btb_lc_id')->whereNull('t.deleted_at')
            ->whereNull('a.paid_on')->whereNotNull('a.accepted_on')->where('a.maturity_on', '<=', $soon)->orderBy('a.maturity_on')
            ->leftJoin('currencies as c', 'c.id', '=', 't.currency_id')
            ->get(['a.id', 'a.bill_no', 'a.maturity_on', 'a.amount', 't.btb_no', 't.id as btb_id', 't.exchange_rate', 'c.code as currency']);

        $atBank = DB::table('lc_document_submissions as d')->whereNull('d.deleted_at')->whereNull('d.accepted_on')->join('lcs as l', 'l.id', '=', 'd.lc_id');

        return [
            'exps' => $exps,
            'exp_submit_late' => $exps->where('state', 'overdue')->count(),
            'exp_money_late' => $exps->where('state', 'repatriation_overdue')->count(),
            'lcs' => $lcs,
            'bills' => $bills,
            'bills_bdt' => round($bills->sum(fn ($b) => (float) $b->amount * (float) $b->exchange_rate), 2),
            'bank_n' => (clone $atBank)->count(),
            'bank_bdt' => round((float) (clone $atBank)->sum('d.base_amount'), 2),
            'bank' => (clone $atBank)->orderBy('d.submitted_on')->limit(10)->get(['d.id', 'd.code', 'd.submitted_on', 'd.amount', 'l.lc_no']),
        ];
    }

    public static function accounts(): array
    {
        $positions = collect(Treasury::positions());
        $invoices = self::openInvoices();
        $today = now()->toDateString();

        $payables = DB::table('factory_payables')->whereNull('deleted_at')->where('status', 'Active')->get()
            ->map(function ($p) use ($today) {
                $p->open = Income::payableSettled($p)['open'];
                $p->open_bdt = $p->open * (float) $p->exchange_rate;
                $p->overdue = $p->due_on && $p->due_on < $today;

                return $p;
            })->filter(fn ($p) => $p->open > 0.005);

        $toCome = Income::moneyToCome(500)->filter(fn ($c) => Income::ciIsOurs($c))
            ->sum(fn ($c) => $c->open * (float) DB::table('commercial_invoices')->where('id', $c->id)->value('exchange_rate'));

        $btb = DB::table('btb_acceptances as a')->join('btb_lcs as t', 't.id', '=', 'a.btb_lc_id')->whereNull('t.deleted_at')
            ->whereNull('a.paid_on')->whereNotNull('a.accepted_on')->sum(DB::raw('a.amount * t.exchange_rate'));

        $budget = null;
        $year = DB::table('financial_years')->where('start_date', '<=', $today)->where('end_date', '>=', $today)->first();
        if ($year && Schema::hasTable('budgets')) {
            $upto = (int) Carbon::parse($year->start_date)->diffInMonths(now()->startOfMonth()) + 1;
            $budgets = Budget::approvedIn((int) $year->id, $upto);
            $whole = collect($budgets)->first(fn ($b) => ! $b->budget->branch_id && ! $b->budget->cost_center_id) ?? ($budgets[0] ?? null);
            if ($whole) {
                $e = $whole->report['totals']['Expense'];
                $budget = (object) ['scope' => $whole->scope, 'label' => $whole->report['label'], 'budget' => $e['budget'], 'actual' => $e['actual'],
                    'pct' => $e['budget'] > 0 ? round($e['actual'] / $e['budget'] * 100, 1) : null, 'over' => $whole->over->count(), 'id' => $whole->budget->id];
            }
        }

        return [
            'positions' => $positions,
            'cash_bdt' => round($positions->sum('value'), 2),
            'receivable_bdt' => round($invoices->sum('open_bdt'), 2),
            'receivable_overdue_bdt' => round($invoices->where('overdue', true)->sum('open_bdt'), 2),
            'to_come_bdt' => round((float) $toCome, 2),
            'payable_bdt' => round($payables->sum('open_bdt'), 2),
            'payable_overdue_bdt' => round($payables->where('overdue', true)->sum('open_bdt'), 2),
            'btb_bdt' => round((float) $btb, 2),
            'budget' => $budget,
        ];
    }

    /** Commission invoices with money still open, in taka, marked overdue past their due date. */
    public static function openInvoices(): Collection
    {
        $today = now()->toDateString();

        return DB::table('commission_invoices as i')->whereNull('i.deleted_at')->where('i.status', 'Active')
            ->leftJoin('users as u', 'u.id', '=', 'i.payer_id')->orderBy('i.due_on')
            ->get(['i.*', DB::raw('coalesce(u.code, u.company_name, u.name) as payer')])
            ->map(function ($i) use ($today) {
                $i->open = Income::invoiceOpen($i);
                $i->open_bdt = round($i->open * (float) $i->exchange_rate, 2);
                $i->overdue = $i->due_on && $i->due_on < $today;

                return $i;
            })->filter(fn ($i) => $i->open > 0.005)->values();
    }

    public static function money($v): string
    {
        return $v === null ? '—' : number_format((float) $v, 2);
    }

    public static function show(string $kind, $v): string
    {
        return match (true) {
            $v === null => '—',
            $kind === 'pct' => number_format((float) $v, 1) . '%',
            $kind === 'count' => number_format((float) $v, 0),
            default => number_format((float) $v, 2),
        };
    }

    /* ------------------------------------------------------------------ report emails */

    /** Whether a schedule is due to send at this moment (checked every few minutes by erp:send-reports). */
    public static function isDue(object $s, ?Carbon $now = null): bool
    {
        $now ??= now();
        if ($s->status !== 'Active' || $s->deleted_at) {
            return false;
        }
        [$h, $m] = array_map('intval', explode(':', $s->send_at ?: '08:00'));
        $slot = $now->copy()->setTime($h, $m);
        if ($now->lt($slot)) {
            return false;
        }
        if ($s->frequency === 'weekly' && (int) $s->weekday !== $now->dayOfWeekIso) {
            return false;
        }
        if ($s->frequency === 'monthly' && (int) $s->month_day !== $now->day) {
            return false;
        }

        // Once per slot: not again after it has run at or after today's send time.
        return ! $s->last_run_at || Carbon::parse($s->last_run_at)->lt($slot);
    }

    /** The data and title of a report email. */
    public static function mailReport(string $code): array
    {
        $month = now()->format('Y-m');

        return match ($code) {
            'management' => ['title' => __('Management summary for :m', ['m' => now()->format('F Y')]), 'data' => self::management($month, null)],
            'shipments' => ['title' => __('Shipments due and late'), 'data' => self::shipmentsDue()],
            'receivables' => ['title' => __('Money to receive'), 'data' => ['invoices' => self::openInvoices(), 'accounts' => self::accounts()]],
            'commercial' => ['title' => __('LCs, BTB bills and EXP forms'), 'data' => self::commercial()],
            'merchandising' => ['title' => __('Late work in merchandising'), 'data' => self::merchandising(null)],
            'attention' => ['title' => __('Needs attention'), 'data' => self::attentionMail()],
            default => ['title' => $code, 'data' => []],
        };
    }

    /** The Needs Attention lines for an email (no one is signed in, so approvals are counted by kind for everyone). */
    public static function attentionMail(): array
    {
        $lines = array_values(array_filter(self::owner(now()->format('Y-m'), null)['attention'], fn ($a) => $a[3] !== 'admin.myapprovals.index'));
        $approvals = [];
        foreach (Approvals::waitingByKind() as $label => $n) {
            $approvals[] = [$label, $n];
        }

        return ['lines' => $lines, 'approvals' => $approvals];
    }

    public static function shipmentsDue(): array
    {
        $today = now()->toDateString();
        $rows = DB::table('shipments as s')->whereNull('s.deleted_at')->where('s.stage', 'draft')->whereNotNull('s.etd')
            ->where('s.etd', '<=', now()->addDays(14)->toDateString())->leftJoin('users as b', 'b.id', '=', 's.buyer_id')
            ->orderBy('s.etd')->limit(100)->get(['s.id', 's.code', 's.etd', 's.ex_factory_on', 's.destination', DB::raw('coalesce(b.code, b.company_name, b.name) as buyer')]);

        return ['late' => $rows->filter(fn ($r) => $r->etd < $today)->values(), 'due' => $rows->filter(fn ($r) => $r->etd >= $today)->values()];
    }

    /** @return string[] the email addresses of a schedule, cleaned */
    public static function recipients(?string $text): array
    {
        return array_values(array_unique(array_filter(array_map(fn ($e) => strtolower(trim($e)), preg_split('/[,;\s]+/', (string) $text)))));
    }

    /**
     * Sends one schedule's report to its recipients and logs each send in integration_logs.
     *
     * @return array [sent count, error or null]
     */
    public static function send(object $s): array
    {
        $report = self::mailReport((string) $s->report_code);
        $html = view('admin.board.mail', ['code' => $s->report_code, 'title' => $report['title'], 'd' => $report['data'],
            'schedule' => $s, 'site' => (string) (gs('site_name') ?: config('app.name'))])->render();
        $subject = ($s->name ?: $report['title']) . ' · ' . now()->format('d M Y');
        $sent = 0;
        $error = null;
        foreach (self::recipients($s->recipients) as $to) {
            try {
                Mailer::html($to, $subject, $html);
                $sent++;
                self::log('mail', 'out', 'report ' . $s->report_code . ' to ' . $to, 250, null);
            } catch (\Throwable $e) {
                $error = mb_substr($e->getMessage(), 0, 180);
                self::log('mail', 'out', 'report ' . $s->report_code . ' to ' . $to, null, $error);
            }
        }
        DB::table('report_schedules')->where('id', $s->id)->update([
            'last_run_at' => now(), 'last_result' => $error ? ($sent ? 'partly' : 'failed') : 'sent', 'last_error' => $error, 'updated_at' => now(),
        ]);

        return [$sent, $error];
    }

    /** One row in the integration log. */
    public static function log(string $service, string $direction, string $endpoint, ?int $status, ?string $error): void
    {
        DB::table('integration_logs')->insert([
            'service' => mb_substr($service, 0, 30), 'direction' => $direction, 'endpoint' => mb_substr($endpoint, 0, 191),
            'http_status' => $status, 'error' => $error, 'status' => 'Active',
            'entry_id' => auth('admin')->id(), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
