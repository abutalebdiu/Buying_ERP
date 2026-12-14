<?php

namespace App\Http\Controllers\Admin\Budget;

use App\Http\Controllers\Controller;
use App\Lib\Audit;
use App\Lib\FinancialYears;
use App\Support\Budget;
use App\Support\Treasury;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Budget and treasury screens (design 7.14, plan step S50): a budget's monthly lines, filling them from another
 * year, approval by a second user and new versions; budget against actual for every approved budget of a year
 * (by department when budgets are made per cost center); and the Treasury Desk with the cash and bank position and
 * a week-by-week cash forecast.
 */
class BudgetDeskController extends Controller
{
    private function budget($id): object
    {
        $b = Budget::get($id);
        abort_unless($b, 404);

        return $b;
    }

    /** Save the grid: one amount per ledger and month, a yearly amount to spread, and a ledger to add. */
    public function lines(Request $request, $budget)
    {
        $b = $this->budget($budget);
        Budget::assertDraft($b);
        $months = array_column(Budget::months($b), 0);
        $ledgers = Budget::ledgers()->keyBy('id');
        $max = Budget::MAX_AMOUNT;
        $request->validate([
            'amt' => ['nullable', 'array'],
            'amt.*' => ['array'],
            'amt.*.*' => ['nullable', 'numeric', 'min:0', "max:$max"],
            'year' => ['nullable', 'array'],
            'year.*' => ['nullable', 'numeric', 'min:0', "max:$max"],
            'add_ledger_id' => ['nullable', 'integer'],
            'add_amount' => ['nullable', 'required_with:add_ledger_id', 'numeric', 'min:0.01', "max:$max"],
        ], [], ['amt.*.*' => __('monthly amount'), 'year.*' => __('yearly amount'), 'add_ledger_id' => __('ledger to add'), 'add_amount' => __('yearly amount to add')]);

        $rows = [];
        foreach ((array) $request->input('amt', []) as $ledger => $byMonth) {
            if (! $ledgers->has((int) $ledger)) {
                throw ValidationException::withMessages(['amt' => __('A budget line must be on an active income or expense ledger that takes postings.')]);
            }
            foreach ((array) $byMonth as $m => $v) {
                if (! in_array((int) $m, $months, true)) {
                    throw ValidationException::withMessages(['amt' => __('Month :m is not in this budget\'s year.', ['m' => $m])]);
                }
                $rows[(int) $ledger][(int) $m] = (float) $v;
            }
        }
        foreach ((array) $request->input('year', []) as $ledger => $v) {
            if ($v === null || $v === '' || ! isset($rows[(int) $ledger])) {
                continue;
            }
            $rows[(int) $ledger] = array_combine($months, Budget::spread((float) $v, count($months)));
        }
        if ($request->filled('add_ledger_id')) {
            $add = (int) $request->add_ledger_id;
            if (! $ledgers->has($add)) {
                throw ValidationException::withMessages(['add_ledger_id' => __('Choose an active income or expense ledger that takes postings.')]);
            }
            $saved = Budget::lines((int) $b->id)[$add] ?? [];
            if (isset($rows[$add]) ? array_sum($rows[$add]) > 0.005 : array_sum($saved) > 0.005) {
                throw ValidationException::withMessages(['add_ledger_id' => __(':l is already in this budget; change its row instead.', ['l' => $ledgers[$add]->name])]);
            }
            $rows[$add] = array_combine($months, Budget::spread((float) $request->add_amount, count($months)));
        }
        $n = Budget::saveLines($b, $rows);

        return back()->withNotify([['success', __('Budget saved: :n monthly amounts, :t in all.', ['n' => DB::table('budget_lines')->where('budget_id', $b->id)->count(), 't' => number_format(Budget::total((int) $b->id), 2)])]]);
    }

    /** Start from the actuals of another year, changed by a percentage. */
    public function fill(Request $request, $budget)
    {
        $b = $this->budget($budget);
        Budget::assertDraft($b);
        $data = $request->validate([
            'source_year_id' => ['required', 'integer', 'exists:financial_years,id'],
            'pct' => ['required', 'numeric', 'min:-100', 'max:1000'],
        ], [], ['source_year_id' => __('year to copy from'), 'pct' => __('change (%)')]);
        $n = Budget::fillFromYear($b, (int) $data['source_year_id'], (float) $data['pct']);

        return back()->withNotify([[$n ? 'success' : 'info', $n
            ? __(':n ledgers filled from that year\'s actuals.', ['n' => $n])
            : __('That year has no income or expense in the books for this scope, so nothing was filled.')]]);
    }

    public function approve($budget)
    {
        $b = $this->budget($budget);
        Budget::approve($b, (int) auth('admin')->id());
        $after = Budget::get($b->id);
        Audit::record('approved', $this->model('budgets', $after), ['stage' => $b->stage], ['stage' => 'Approved']);

        return back()->withNotify([['success', __('Budget approved. It now counts in budget against actual and in the check on spending.')]]);
    }

    public function copy($budget)
    {
        $b = $this->budget($budget);
        $id = Budget::copy($b, (int) auth('admin')->id());

        return redirect()->route('admin.budget.show', $id)->withNotify([['success', __('Version :v made as a draft with the same lines. Change it, then have it approved.', ['v' => Budget::get($id)->version])]]);
    }

    /** Budget against actual for every approved budget of a year, up to a month. */
    public function report(Request $request)
    {
        $years = DB::table('financial_years')->orderByDesc('start_date')->get();
        $current = FinancialYears::current();
        $yearId = (int) ($request->query('year') ?: ($current->id ?? ($years->first()->id ?? 0)));
        $year = $years->firstWhere('id', $yearId);
        $months = $year ? \App\Support\Finance::months($year) : [];
        $today = now()->toDateString();
        $default = count($months);
        foreach ($months as $i => $m) {
            if ($today <= $m[3]) {
                $default = $i + 1;
                break;
            }
        }
        $upto = max(1, min(count($months) ?: 1, (int) ($request->query('upto') ?: $default)));
        $budgets = $year ? Budget::approvedIn($yearId, $upto) : [];
        $drafts = $year ? DB::table('budgets')->whereNull('deleted_at')->where('financial_year_id', $yearId)->where('stage', 'Draft')->count() : 0;

        return view('admin.budget.report', compact('years', 'year', 'months', 'upto', 'budgets', 'drafts'));
    }

    // ------------------------------------------------------------------ treasury

    public function treasury(Request $request)
    {
        $positions = Treasury::positions();
        $opening = round(array_sum(array_column($positions, 'value')), 2);
        $items = Treasury::items();
        $weeks = (int) Budget::setting('treasury.weeks');
        $forecast = Treasury::weeks($opening, $items, $weeks);
        $end = end($forecast['weeks'])->to;
        $soon = $items->filter(fn ($i) => $i->date <= now()->addDays(27)->toDateString())->values();
        $byCurrency = collect($positions)->groupBy('currency')->map(fn ($g) => ['balance' => $g->sum('balance'), 'value' => $g->sum('value')]);
        $settings = collect(Budget::SETTINGS)->mapWithKeys(fn ($v, $k) => [$k => Budget::setting($k)])->all();
        $lowest = collect($forecast['weeks'])->sortBy('closing')->first();

        return view('admin.budget.treasury', compact('positions', 'opening', 'items', 'forecast', 'weeks', 'end', 'soon', 'byCurrency', 'settings', 'lowest'));
    }

    public function settings(Request $request)
    {
        $fields = collect(Budget::SETTINGS)->mapWithKeys(fn ($v, $k) => [str_replace('.', '_', $k) => $v]);
        $data = $request->validate($fields->map(fn ($v) => $v[1])->all(), [], $fields->map(fn ($v) => __($v[0]))->all());
        foreach (Budget::SETTINGS as $key => [$label, $rules, $type]) {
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
                $id = DB::table('settings')->insertGetId(['key' => $key, 'group' => explode('.', $key)[0], 'value' => $value, 'type' => $type,
                    'status' => 'Active', 'entry_id' => auth('admin')->id(), 'created_at' => now(), 'updated_at' => now()]);
                $row = DB::table('settings')->where('id', $id)->first();
            }
            Audit::record('updated', $this->model('settings', $row), ['key' => $key, 'value' => $before], ['key' => $key, 'value' => $value]);
        }

        return redirect()->route('admin.treasury.desk')->withNotify([['success', __('Budget and treasury settings saved.')]]);
    }

    private function model(string $table, object $row): Model
    {
        $m = new class extends Model {};
        $m->setTable($table);

        return $m->newFromBuilder((array) $row)->setTable($table);
    }
}
