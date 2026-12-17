<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/**
 * Budgets (design 7.14, plan step S50).
 *
 * A budget is one financial year for the whole company, one branch or one cost center (a department), with a
 * taka amount per income or expense ledger per month. It starts as a Draft, is approved by someone other than the
 * person who made it, and then counts; approving a new version of the same scope supersedes the old one, so the
 * history stays. "Actual" is what the journal holds on the same ledgers in the same months, narrowed to the
 * branch (the entry's branch) or the cost center (the line's cost center) when the budget is for one.
 */
class Budget
{
    /** key => [label, validation, type, default]. Shared with the Treasury Desk, which saves them. */
    public const SETTINGS = [
        'budget.control' => ['Spending over an approved budget', ['required', 'in:off,warn,block'], 'string', 'warn'],
        'treasury.weeks' => ['Weeks in the cash forecast', ['required', 'integer', 'min:4', 'max:26'], 'number', '13'],
        'treasury.min_cash' => ['Lowest cash and bank balance to keep (BDT)', ['required', 'numeric', 'min:0', 'max:999999999999'], 'number', '0'],
        'treasury.export_days' => ['Export money expected, days after the B/L date', ['required', 'integer', 'min:0', 'max:180'], 'number', '60'],
    ];

    public const CONTROLS = [
        'off' => 'Off: say nothing',
        'warn' => 'Warn: save the expense and show a warning',
        'block' => 'Block: refuse an expense that goes over',
    ];

    public const STAGES = ['Draft' => 'secondary', 'Approved' => 'success', 'Superseded' => 'warning'];

    public const MAX_AMOUNT = 999999999999.99;

    public static function setting(string $key)
    {
        $default = self::SETTINGS[$key][3] ?? null;
        if (! Schema::hasTable('settings')) {
            return $default;
        }
        $v = DB::table('settings')->whereNull('deleted_at')->where('key', $key)->value('value');

        return $v === null || $v === '' ? $default : $v;
    }

    public static function get($id): ?object
    {
        return DB::table('budgets')->whereNull('deleted_at')->where('id', $id)->first();
    }

    public static function year($id): ?object
    {
        return $id ? DB::table('financial_years')->where('id', $id)->first() : null;
    }

    /** "Whole company", the branch, or the cost center with its branch. */
    public static function scopeLabel(object $b): string
    {
        if ($b->cost_center_id) {
            $cc = DB::table('cost_centers')->where('id', $b->cost_center_id)->first(['code', 'name']);

            return $cc ? trim($cc->name.' ('.$cc->code.')') : __('Cost center #:id', ['id' => $b->cost_center_id]);
        }
        if ($b->branch_id) {
            return (string) (DB::table('branches')->where('id', $b->branch_id)->value('name') ?: __('Branch #:id', ['id' => $b->branch_id]));
        }

        return __('Whole company');
    }

    /** The income and expense ledgers a budget line can use: postable and active. */
    public static function ledgers()
    {
        return DB::table('ledger_accounts')->where('is_group', 0)->where('status', 'Active')->whereIn('type', ['Income', 'Expense'])
            ->orderBy('type')->orderBy('code')->get(['id', 'code', 'name', 'type']);
    }

    /** The months of the budget's year in order: [month number, label, first day, last day]. */
    public static function months(object $b): array
    {
        $year = self::year($b->financial_year_id);

        return $year ? Finance::months($year) : [];
    }

    /** [ledger id => [month => amount]] */
    public static function lines(int $budgetId): array
    {
        $out = [];
        foreach (DB::table('budget_lines')->where('budget_id', $budgetId)->get() as $l) {
            $out[(int) $l->ledger_account_id][(int) $l->month] = (float) $l->amount;
        }

        return $out;
    }

    public static function total(int $budgetId, ?string $type = null): float
    {
        return round((float) DB::table('budget_lines as l')->join('ledger_accounts as a', 'a.id', '=', 'l.ledger_account_id')
            ->where('l.budget_id', $budgetId)->when($type, fn ($q) => $q->where('a.type', $type))->sum('l.amount'), 2);
    }

    /**
     * What the books hold on income and expense ledgers between two dates, by ledger and month, for the scope of a
     * budget: an expense as debit less credit, an income as credit less debit.
     *
     * @return array [ledger id => [month => amount]]
     */
    public static function actuals(?int $branchId, ?int $costCenterId, string $from, string $to, ?array $ledgerIds = null, ?int $exceptEntry = null): array
    {
        $rows = DB::table('journal_lines as l')->join('journal_entries as e', 'e.id', '=', 'l.journal_entry_id')
            ->join('ledger_accounts as a', 'a.id', '=', 'l.ledger_account_id')
            ->whereIn('a.type', ['Income', 'Expense'])->whereBetween('e.date', [$from, $to])
            ->when($branchId, fn ($q) => $q->where('e.branch_id', $branchId))
            ->when($costCenterId, fn ($q) => $q->where('l.cost_center_id', $costCenterId))
            ->when($ledgerIds !== null, fn ($q) => $q->whereIn('l.ledger_account_id', $ledgerIds ?: [0]))
            ->when($exceptEntry, fn ($q) => $q->where('e.id', '!=', $exceptEntry))
            ->groupBy('l.ledger_account_id', 'a.type', DB::raw('month(e.date)'))
            ->get(['l.ledger_account_id', 'a.type', DB::raw('month(e.date) as m'), DB::raw('sum(l.debit) as dr'), DB::raw('sum(l.credit) as cr')]);
        $out = [];
        foreach ($rows as $r) {
            $v = $r->type === 'Expense' ? (float) $r->dr - (float) $r->cr : (float) $r->cr - (float) $r->dr;
            $out[(int) $r->ledger_account_id][(int) $r->m] = round(($out[(int) $r->ledger_account_id][(int) $r->m] ?? 0) + $v, 2);
        }

        return $out;
    }

    /**
     * Budget against actual for each ledger of a budget, up to and including the n-th month of its year (1-based).
     * Ledgers that have actual spending in the scope but no line are listed too, as unbudgeted.
     */
    public static function report(object $b, ?int $upto = null): array
    {
        $months = self::months($b);
        $upto = max(1, min(count($months) ?: 1, $upto ?: count($months)));
        $in = array_slice($months, 0, $upto);
        $lines = self::lines((int) $b->id);
        $actual = $months ? self::actuals($b->branch_id ? (int) $b->branch_id : null, $b->cost_center_id ? (int) $b->cost_center_id : null,
            $months[0][2], end($in)[3]) : [];
        $ledgers = DB::table('ledger_accounts')->whereIn('id', array_unique(array_merge(array_keys($lines), array_keys($actual))) ?: [0])
            ->orderBy('type')->orderBy('code')->get(['id', 'code', 'name', 'type']);
        $rows = [];
        $tot = ['Income' => ['budget' => 0, 'actual' => 0, 'year' => 0], 'Expense' => ['budget' => 0, 'actual' => 0, 'year' => 0]];
        foreach ($ledgers as $l) {
            $bud = 0;
            $act = 0;
            $byMonth = [];
            foreach ($in as [$m]) {
                $bud += $lines[$l->id][$m] ?? 0;
                $act += $actual[$l->id][$m] ?? 0;
                $byMonth[$m] = ['budget' => $lines[$l->id][$m] ?? 0, 'actual' => $actual[$l->id][$m] ?? 0];
            }
            $year = array_sum($lines[$l->id] ?? []);
            if (abs($bud) < 0.005 && abs($act) < 0.005 && abs($year) < 0.005) {
                continue;
            }
            // For an expense, spending under budget is good; for income, earning over it is.
            $variance = $l->type === 'Expense' ? $bud - $act : $act - $bud;
            $rows[] = (object) [
                'id' => $l->id, 'code' => $l->code, 'name' => $l->name, 'type' => $l->type, 'budget' => round($bud, 2), 'actual' => round($act, 2),
                'year' => round($year, 2), 'variance' => round($variance, 2), 'used' => $bud > 0.005 ? round($act / $bud * 100, 1) : null,
                'unbudgeted' => ! isset($lines[$l->id]), 'months' => $byMonth,
                'over' => $l->type === 'Expense' && isset($lines[$l->id]) && $act > $bud + 0.005,
            ];
            $tot[$l->type ?? '']['budget'] += $bud;
            $tot[$l->type ?? '']['actual'] += $act;
            $tot[$l->type ?? '']['year'] += $year;
        }

        return ['rows' => $rows, 'totals' => $tot, 'upto' => $upto, 'months' => $months, 'label' => end($in)[1] ?? ''];
    }

    /** The approved budgets in a year, with their scope and totals against actual up to a month. */
    public static function approvedIn(int $yearId, ?int $upto = null): array
    {
        $out = [];
        foreach (DB::table('budgets')->whereNull('deleted_at')->where('status', 'Active')->where('stage', 'Approved')
            ->where('financial_year_id', $yearId)->orderByRaw('cost_center_id is not null, branch_id is not null, id')->get() as $b) {
            $r = self::report($b, $upto);
            $out[] = (object) ['budget' => $b, 'scope' => self::scopeLabel($b), 'report' => $r,
                'over' => collect($r['rows'])->where('over', true)->values()];
        }

        return $out;
    }

    // ------------------------------------------------------------------ control on spending

    /**
     * Approved budgets that an expense on this ledger, date and scope would take over their budget to date.
     *
     * @return string[] one sentence per budget gone over
     */
    public static function overspend(string $date, int $ledgerId, ?int $branchId, ?int $costCenterId, float $amount, ?int $exceptEntry = null): array
    {
        $year = DB::table('financial_years')->where('start_date', '<=', $date)->where('end_date', '>=', $date)->first();
        if (! $year) {
            return [];
        }
        $ledger = DB::table('ledger_accounts')->where('id', $ledgerId)->first(['name', 'type']);
        if (! $ledger || $ledger->type !== 'Expense') {
            return [];
        }
        $out = [];
        $budgets = DB::table('budgets')->whereNull('deleted_at')->where('status', 'Active')->where('stage', 'Approved')
            ->where('financial_year_id', $year->id)
            ->where(fn ($q) => $q->whereNull('branch_id')->when($branchId, fn ($q) => $q->orWhere('branch_id', $branchId)))
            ->where(fn ($q) => $q->whereNull('cost_center_id')->when($costCenterId, fn ($q) => $q->orWhere('cost_center_id', $costCenterId)))
            ->get();
        foreach ($budgets as $b) {
            $lines = self::lines((int) $b->id)[$ledgerId] ?? null;
            if ($lines === null) {
                continue;
            }
            $months = self::months($b);
            $budget = 0;
            $last = null;
            foreach ($months as $m) {
                $budget += $lines[$m[0]] ?? 0;
                $last = $m;
                if ($date <= $m[3]) {
                    break;
                }
            }
            $act = self::actuals($b->branch_id ? (int) $b->branch_id : null, $b->cost_center_id ? (int) $b->cost_center_id : null,
                $months[0][2], $last[3], [$ledgerId], $exceptEntry);
            $spent = round(array_sum($act[$ledgerId] ?? []) + $amount, 2);
            if ($spent > round($budget, 2) + 0.005) {
                $out[] = __(':l in the :s budget (:b v:v) would reach :x against :y budgeted up to :m.', [
                    'l' => $ledger->name, 's' => self::scopeLabel($b), 'b' => $b->name, 'v' => $b->version,
                    'x' => number_format($spent, 2), 'y' => number_format($budget, 2), 'm' => $last[1],
                ]);
            }
        }

        return $out;
    }

    // ------------------------------------------------------------------ changing a budget

    public static function nextVersion(?int $yearId, ?int $branchId, ?int $costCenterId, ?int $except = null): int
    {
        return 1 + (int) DB::table('budgets')->where('financial_year_id', $yearId)
            ->where(fn ($q) => $branchId ? $q->where('branch_id', $branchId) : $q->whereNull('branch_id'))
            ->where(fn ($q) => $costCenterId ? $q->where('cost_center_id', $costCenterId) : $q->whereNull('cost_center_id'))
            ->when($except, fn ($q) => $q->where('id', '!=', $except))->max('version');
    }

    public static function assertDraft(object $b): void
    {
        if (($b->stage ?? 'Draft') !== 'Draft') {
            throw ValidationException::withMessages(['budget' => __('This budget is :s, so it cannot change. Copy it as a new version and change that.', ['s' => __($b->stage)])]);
        }
    }

    /**
     * Replace the lines of a draft budget. $rows: [ledger id => [month => amount]]; a ledger whose months are all
     * zero is taken off.
     */
    public static function saveLines(object $b, array $rows): int
    {
        self::assertDraft($b);
        $months = array_column(self::months($b), 0);
        $n = 0;
        DB::transaction(function () use ($b, $rows, $months, &$n) {
            // Only the ledgers given are replaced; the other rows of the budget stay as they are.
            DB::table('budget_lines')->where('budget_id', $b->id)->whereIn('ledger_account_id', array_map('intval', array_keys($rows)))->delete();
            foreach ($rows as $ledger => $byMonth) {
                foreach ($months as $m) {
                    $amt = round((float) ($byMonth[$m] ?? 0), 2);
                    if (abs($amt) < 0.005) {
                        continue;
                    }
                    DB::table('budget_lines')->insert(['budget_id' => $b->id, 'ledger_account_id' => (int) $ledger, 'month' => $m,
                        'amount' => $amt, 'created_at' => now(), 'updated_at' => now()]);
                    $n++;
                }
            }
            DB::table('budgets')->where('id', $b->id)->update(['edit_id' => auth('admin')->id(), 'updated_at' => now()]);
        });

        return $n;
    }

    /** Spread a yearly amount over the months: whole taka each month, the rounding left in the last. */
    public static function spread(float $yearly, int $count): array
    {
        if ($count < 1) {
            return [];
        }
        $each = floor($yearly / $count * 100) / 100;
        $out = array_fill(0, $count, $each);
        $out[$count - 1] = round($yearly - $each * ($count - 1), 2);

        return $out;
    }

    /**
     * The actuals of another year in the same scope as a starting point, changed by a percentage. Each ledger with
     * actuals replaces that ledger's lines; ledgers without actuals keep theirs.
     */
    public static function fillFromYear(object $b, int $sourceYearId, float $pct): int
    {
        self::assertDraft($b);
        $source = self::year($sourceYearId);
        if (! $source) {
            return 0;
        }
        $act = self::actuals($b->branch_id ? (int) $b->branch_id : null, $b->cost_center_id ? (int) $b->cost_center_id : null,
            (string) $source->start_date, (string) $source->end_date);
        $rows = self::lines((int) $b->id);
        $filled = 0;
        foreach ($act as $ledger => $byMonth) {
            $vals = array_map(fn ($v) => max(0, round($v * (1 + $pct / 100), 2)), $byMonth);
            if (array_sum($vals) < 0.005) {
                continue;
            }
            $rows[$ledger] = $vals;
            $filled++;
        }
        self::saveLines($b, $rows);

        return $filled;
    }

    /** Approve a draft: someone other than its maker, at least one line; the scope's earlier approved one is superseded. */
    public static function approve(object $b, int $adminId): void
    {
        self::assertDraft($b);
        if ((int) $b->entry_id === $adminId) {
            throw ValidationException::withMessages(['budget' => __('The person who made a budget cannot approve it. Ask another user.')]);
        }
        if (! DB::table('budget_lines')->where('budget_id', $b->id)->exists()) {
            throw ValidationException::withMessages(['budget' => __('Add at least one budget line before approving.')]);
        }
        if ($b->status !== 'Active') {
            throw ValidationException::withMessages(['budget' => __('An inactive budget cannot be approved.')]);
        }
        $year = self::year($b->financial_year_id);
        if (! $year || $year->status === 'Closed') {
            throw ValidationException::withMessages(['budget' => __('The financial year is closed.')]);
        }
        DB::transaction(function () use ($b, $adminId) {
            DB::table('budgets')->whereNull('deleted_at')->where('id', '!=', $b->id)->where('stage', 'Approved')
                ->where('financial_year_id', $b->financial_year_id)
                ->where(fn ($q) => $b->branch_id ? $q->where('branch_id', $b->branch_id) : $q->whereNull('branch_id'))
                ->where(fn ($q) => $b->cost_center_id ? $q->where('cost_center_id', $b->cost_center_id) : $q->whereNull('cost_center_id'))
                ->update(['stage' => 'Superseded', 'updated_at' => now()]);
            DB::table('budgets')->where('id', $b->id)->update(['stage' => 'Approved', 'approved_by' => $adminId, 'approved_at' => now(), 'updated_at' => now()]);
        });
    }

    /** A new draft version of the same scope with the same lines. */
    public static function copy(object $b, int $adminId): int
    {
        return DB::transaction(function () use ($b, $adminId) {
            $id = DB::table('budgets')->insertGetId([
                'financial_year_id' => $b->financial_year_id, 'branch_id' => $b->branch_id, 'cost_center_id' => $b->cost_center_id,
                'name' => $b->name, 'version' => self::nextVersion($b->financial_year_id, $b->branch_id, $b->cost_center_id),
                'stage' => 'Draft', 'remarks' => __('Copied from version :v.', ['v' => $b->version]), 'status' => 'Active',
                'entry_id' => $adminId, 'created_at' => now(), 'updated_at' => now(),
            ]);
            foreach (DB::table('budget_lines')->where('budget_id', $b->id)->get() as $l) {
                DB::table('budget_lines')->insert(['budget_id' => $id, 'ledger_account_id' => $l->ledger_account_id, 'month' => $l->month,
                    'amount' => $l->amount, 'created_at' => now(), 'updated_at' => now()]);
            }

            return $id;
        });
    }

    public static function monthIndex(object $b, string $date): int
    {
        foreach (self::months($b) as $i => $m) {
            if ($date <= $m[3]) {
                return $i + 1;
            }
        }

        return count(self::months($b));
    }

    public static function today(): string
    {
        return Carbon::now()->toDateString();
    }
}
