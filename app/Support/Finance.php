<?php

namespace App\Support;

use App\Lib\ChartOfAccounts;
use App\Models\Account\LedgerAccount;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Finance and accounting for the buying house (design 7.13; Decisions Master D04, D05, D06, D08, D14).
 *
 * The books themselves stay where they were: App\Lib\Journal writes every entry, the chart of accounts, the
 * financial years, the trial balance and the statements are the old ones. This class adds what the export side
 * needs: the buying-house ledgers, the posting rules (which ledger each event debits and credits, editable on
 * screen, D14), month locks, foreign-currency balances for revaluation and the finance settings. The entries
 * themselves are built by App\Support\Posting.
 */
class Finance
{
    /** The buying-house ledgers: code, name, type, subtype. Added under the old chart, never renamed afterwards. */
    public const LEDGERS = [
        ['1121', 'Export Bills Receivable', 'Asset', 'Current Asset'],
        ['1122', 'Commission Receivable', 'Asset', 'Current Asset'],
        ['1123', 'Claims Recoverable from Factories', 'Asset', 'Current Asset'],
        ['1190', 'BTB Margin with Banks', 'Asset', 'Current Asset'],
        ['2111', 'Factory Payable (pass-through)', 'Liability', 'Current Liability'],
        ['2112', 'BTB Bills Payable', 'Liability', 'Current Liability'],
        ['2113', 'Freight & Forwarding Payable', 'Liability', 'Current Liability'],
        ['2116', 'Buyer Money Held for Factories', 'Liability', 'Current Liability'],
        ['2190', 'Packing Credit & EDF Loans', 'Liability', 'Current Liability'],
        ['4110', 'Export Sales', 'Income', 'Direct Income'],
        ['4350', 'Exchange Gain', 'Income', 'Other Income'],
        ['4400', 'Commission Income', 'Income', 'Direct Income'],
        ['5110', 'Materials Bought for Export', 'Expense', 'Cost of Goods Sold'],
        ['6470', 'Buyer Claims Borne', 'Expense', 'Operating Expense'],
        ['6475', 'Export Money Short', 'Expense', 'Operating Expense'],
        ['6480', 'Freight & Forwarding', 'Expense', 'Operating Expense'],
        ['6490', 'Bank Charges on Export & Commission', 'Expense', 'Operating Expense'],
        ['7200', 'Exchange Loss', 'Expense', 'Non-operating Expense'],
    ];

    /** A blank side on a rule: where the ledger comes from instead. */
    public const FROM_BANK = 'bank';

    public const FROM_SETTLED = 'settled';

    public const FROM_TARGET = 'target';

    public const FROM_LABELS = [
        self::FROM_BANK => 'The bank account on the record',
        self::FROM_SETTLED => 'The ledger being settled',
        self::FROM_TARGET => 'The account the money goes to',
    ];

    /**
     * Every event that posts: label, what a blank debit / credit side means, and when it applies.
     * The amount is always the event's own amount in taka at the record's rate.
     */
    public const EVENTS = [
        'export_invoice' => ['Commercial invoice made final (export bill owed by the buyer)', null, null],
        'factory_payable' => ['Factory payable recorded (pass-through, D04)', null, null],
        'factory_paid' => ['Factory paid directly from a bank account', null, self::FROM_BANK],
        'commission_accrual' => ['Commission invoice, income at shipment (IFRS 15 setting only)', null, null],
        'commission_received' => ['Commission money received, income on receipt (D05 default)', self::FROM_BANK, null],
        'commission_collected' => ['Commission money received against an invoice already booked (IFRS 15 setting)', self::FROM_BANK, null],
        'commission_kept' => ['Commission kept out of export money (pass-through, income on receipt)', null, null],
        'commission_credit_note' => ['Credit note against a booked commission invoice (IFRS 15 setting)', null, null],
        'export_realized' => ['Export money received in the bank', self::FROM_BANK, null],
        'bank_charges' => ['Bank charges taken out of money received', null, self::FROM_SETTLED],
        'export_short' => ['Export money short (written off)', null, null],
        'fx_gain' => ['Exchange gain on settling a foreign amount', self::FROM_SETTLED, null],
        'fx_loss' => ['Exchange loss on settling a foreign amount', null, self::FROM_SETTLED],
        'dist_factory' => ['Export money paid to the factory', null, self::FROM_BANK],
        'dist_btb' => ['Export money paid for a BTB bill', null, self::FROM_BANK],
        'dist_pc' => ['Export money used to repay packing credit', null, self::FROM_BANK],
        'dist_margin' => ['Export money kept as BTB margin', null, self::FROM_BANK],
        'dist_erq' => ['Export money moved to the ERQ account', self::FROM_TARGET, self::FROM_BANK],
        'dist_ait' => ['AIT deducted at source from export money', null, self::FROM_BANK],
        'btb_accepted' => ['BTB bill accepted (own BTB LC, D08)', null, null],
        'btb_paid' => ['BTB bill paid at maturity from the LC bank account', null, self::FROM_BANK],
        'packing_credit' => ['Packing credit or EDF loan received', self::FROM_BANK, null],
        'freight_bill' => ['Freight, C&F or transport bill', null, null],
        'freight_paid' => ['Freight bill paid', null, self::FROM_BANK],
        'claim_credit_note' => ['Credit note to the buyer for a claim', null, null],
        'factory_debit_note' => ['Debit note to the factory', null, null],
        'recovery_payable' => ['Claim recovered by cutting the factory payable', null, null],
        'recovery_cash' => ['Claim money paid by the factory', self::FROM_BANK, null],
        'fx_revaluation_gain' => ['Month-end revaluation gain', self::FROM_SETTLED, null],
        'fx_revaluation_loss' => ['Month-end revaluation loss', null, self::FROM_SETTLED],
    ];

    /** Kinds of business an event never happens in, so a missing rule there is no gap (D04: only pass-through money flows through us). */
    public const NOT_FOR = [
        'export_invoice' => ['agency.commission_only'],
        'factory_payable' => ['agency.commission_only', 'direct.any'],
        'commission_accrual' => ['direct.any'],
        'commission_collected' => ['direct.any'],
        'commission_kept' => ['agency.commission_only', 'direct.any'],
        'commission_credit_note' => ['direct.any'],
        'export_short' => ['agency.commission_only'],
        'recovery_payable' => ['agency.commission_only', 'direct.any'],
    ];

    public static function eventApplies(string $event, string $model, string $path): bool
    {
        return ! in_array($model.'.'.$path, self::NOT_FOR[$event] ?? [], true);
    }

    public const MODELS = ['any' => 'Any', 'agency' => 'Buying house commission', 'direct' => 'Direct export'];

    public const PATHS = ['any' => 'Any', 'pass_through' => 'Full payment through buying house', 'commission_only' => 'Commission only'];

    /** The rules a fresh install starts with: event, business model, money path, debit code, credit code. */
    public const DEFAULT_RULES = [
        ['export_invoice', 'direct', 'any', '1121', '4110'],
        ['export_invoice', 'agency', 'pass_through', '1121', '2116'],
        ['factory_payable', 'agency', 'pass_through', '2116', '2111'],
        ['factory_paid', 'any', 'any', '2111', null],
        ['commission_accrual', 'agency', 'commission_only', '1122', '4400'],
        ['commission_accrual', 'agency', 'pass_through', '2116', '4400'],
        ['commission_received', 'any', 'any', null, '4400'],
        ['commission_collected', 'any', 'any', null, '1122'],
        ['commission_kept', 'agency', 'pass_through', '2116', '4400'],
        ['commission_credit_note', 'agency', 'commission_only', '4400', '1122'],
        ['commission_credit_note', 'agency', 'pass_through', '4400', '2116'],
        ['export_realized', 'any', 'any', null, '1121'],
        ['bank_charges', 'any', 'any', '6490', null],
        ['export_short', 'direct', 'any', '6475', '1121'],
        ['export_short', 'agency', 'pass_through', '2116', '1121'],
        ['fx_gain', 'any', 'any', null, '4350'],
        ['fx_loss', 'any', 'any', '7200', null],
        ['dist_factory', 'any', 'any', '2111', null],
        ['dist_btb', 'any', 'any', '2112', null],
        ['dist_pc', 'any', 'any', '2190', null],
        ['dist_margin', 'any', 'any', '1190', null],
        ['dist_erq', 'any', 'any', null, null],
        ['dist_ait', 'any', 'any', '1150', null],
        ['btb_accepted', 'any', 'any', '5110', '2112'],
        ['btb_paid', 'any', 'any', '2112', null],
        ['packing_credit', 'any', 'any', null, '2190'],
        ['freight_bill', 'any', 'any', '6480', '2113'],
        ['freight_paid', 'any', 'any', '2113', null],
        ['claim_credit_note', 'any', 'any', '6470', '1121'],
        ['factory_debit_note', 'any', 'any', '1123', '6470'],
        ['recovery_payable', 'any', 'any', '2111', '6470'],
        ['recovery_cash', 'any', 'any', null, '6470'],
        ['fx_revaluation_gain', 'any', 'any', null, '4350'],
        ['fx_revaluation_loss', 'any', 'any', '7200', null],
    ];

    /** The settings the Finance Desk sets: key => [label, validation, type, default]. */
    public const SETTINGS = [
        'finance.order_sales' => ['How orders reach the books', ['required', 'in:export,order'], 'string', 'export'],
        'finance.fx_revaluation' => ['Month-end revaluation of foreign balances', ['required', 'in:on,off'], 'string', 'on'],
        'finance.match_days' => ['Bank match: days either side', ['required', 'integer', 'min:0', 'max:31'], 'number', '5'],
    ];

    public const ORDER_SALES = [
        'export' => 'Export flow: commission and final commercial invoices post (D04, D05)',
        'order' => 'Old way: each order posts sales when saved, and the old local-sale screens (order form, order payment and return, requisitions) take new entries',
    ];

    private static array $rules = [];

    private static array $locks = [];

    public static function setting(string $key)
    {
        $default = self::SETTINGS[$key][3] ?? null;
        if (! Schema::hasTable('settings')) {
            return $default;
        }
        $v = DB::table('settings')->whereNull('deleted_at')->where('key', $key)->value('value');

        return $v === null || $v === '' ? $default : $v;
    }

    /** Orders post their old sales entries only when the setting says so; the export flow posts instead. */
    public static function ordersPostSales(): bool
    {
        return self::setting('finance.order_sales') === 'order';
    }

    public static function forget(): void
    {
        self::$rules = [];
        self::$locks = [];
    }

    // ------------------------------------------------------------------ install

    /** Adds the buying-house ledgers, links bank accounts and writes the default rules. Safe to run again. */
    public static function install(): array
    {
        $made = ['ledgers' => 0, 'rules' => 0, 'linked' => 0];
        if (! Schema::hasTable('ledger_accounts')) {
            return $made;
        }
        ChartOfAccounts::sync();
        foreach (self::LEDGERS as [$code, $name, $type, $subtype]) {
            if (LedgerAccount::where('code', $code)->exists()) {
                continue;
            }
            LedgerAccount::create([
                'code' => $code, 'name' => $name, 'type' => $type, 'subtype' => $subtype,
                'parent_id' => self::parentFor($code, $type), 'is_group' => false, 'is_system' => true, 'status' => 'Active',
            ]);
            $made['ledgers']++;
        }
        $made['linked'] = ChartOfAccounts::linkAccounts();

        if (Schema::hasTable('posting_rules')) {
            $ids = LedgerAccount::pluck('id', 'code');
            foreach (self::DEFAULT_RULES as [$event, $model, $path, $dr, $cr]) {
                $exists = DB::table('posting_rules')->whereNull('deleted_at')
                    ->where(['event' => $event, 'business_model' => $model, 'money_path' => $path])->exists();
                if ($exists) {
                    continue;
                }
                DB::table('posting_rules')->insert([
                    'event' => $event, 'business_model' => $model, 'money_path' => $path,
                    'debit_ledger_id' => $dr ? ($ids[$dr] ?? null) : null, 'credit_ledger_id' => $cr ? ($ids[$cr] ?? null) : null,
                    'description' => self::EVENTS[$event][0], 'is_active' => 1, 'status' => 'Active',
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                $made['rules']++;
            }
        }
        self::forget();

        return $made;
    }

    /** 1121 hangs under 1100, 4400 under 4000, 6470 under 6400: the nearest group above it of the same type. */
    private static function parentFor(string $code, string $type): ?int
    {
        foreach ([substr($code, 0, 3).'0', substr($code, 0, 2).'00', substr($code, 0, 1).'000'] as $parent) {
            if ($parent === $code) {
                continue;
            }
            $id = LedgerAccount::where('code', $parent)->where('is_group', true)->where('type', $type)->value('id');
            if ($id) {
                return $id;
            }
        }

        return null;
    }

    // ------------------------------------------------------------------ rules

    /**
     * The rule for an event, the most specific one first: (model, path), (model, any), (any, path), (any, any).
     * Returns null when no active rule covers it, so the event posts nothing and the desk says so.
     */
    public static function rule(string $event, ?string $model = null, ?string $path = null): ?object
    {
        $model = $model ?: 'any';
        $path = $path ?: 'any';
        $key = "$event|$model|$path";
        if (array_key_exists($key, self::$rules)) {
            return self::$rules[$key];
        }
        $rows = DB::table('posting_rules')->whereNull('deleted_at')->where('status', 'Active')->where('is_active', 1)
            ->where('event', $event)->get();
        foreach ([[$model, $path], [$model, 'any'], ['any', $path], ['any', 'any']] as [$m, $p]) {
            $hit = $rows->first(fn ($r) => ($r->business_model ?: 'any') === $m && ($r->money_path ?: 'any') === $p);
            if ($hit) {
                return self::$rules[$key] = $hit;
            }
        }

        return self::$rules[$key] = null;
    }

    /** What a blank side of this event's rule is filled with, or null when that side must name a ledger. */
    public static function blankSide(string $event, string $side): ?string
    {
        return self::EVENTS[$event][$side === 'debit' ? 1 : 2] ?? null;
    }

    public static function eventLabel(?string $event): string
    {
        return __(self::EVENTS[$event][0] ?? (string) $event);
    }

    // ------------------------------------------------------------------ months

    /** True when the month of this date is locked in its financial year. */
    public static function monthLocked(?int $yearId, string $date): bool
    {
        if (! $yearId) {
            return false;
        }
        $month = (int) date('n', strtotime($date));
        $key = "$yearId|$month";
        if (! array_key_exists($key, self::$locks)) {
            self::$locks[$key] = Schema::hasTable('period_locks') && DB::table('period_locks')->whereNull('deleted_at')
                ->where('status', 'Active')->where('financial_year_id', $yearId)->where('month', $month)->exists();
        }

        return self::$locks[$key];
    }

    /** The months of a financial year in order: [month number, label, first day, last day]. */
    public static function months(object $year): array
    {
        $out = [];
        $cursor = \Carbon\Carbon::parse($year->start_date)->startOfMonth();
        $end = \Carbon\Carbon::parse($year->end_date);
        while ($cursor <= $end && count($out) < 24) {
            $out[] = [(int) $cursor->month, $cursor->format('M Y'), $cursor->format('Y-m-d'), $cursor->copy()->endOfMonth()->format('Y-m-d')];
            $cursor->addMonth();
        }

        return $out;
    }

    // ------------------------------------------------------------------ currencies

    public static function baseCurrencyId(): ?int
    {
        static $id = false;
        if ($id === false) {
            $id = DB::table('currencies')->whereNull('deleted_at')->where('is_base', 1)->value('id');
        }

        return $id ? (int) $id : null;
    }

    /** The latest rate on or before a date (Bangladesh Bank rates in exchange_rates). */
    public static function rateOn(int $currencyId, string $date): ?float
    {
        if ($currencyId === self::baseCurrencyId()) {
            return 1.0;
        }
        $rate = DB::table('exchange_rates')->whereNull('deleted_at')->where('status', 'Active')
            ->where('currency_id', $currencyId)->where('rate_date', '<=', $date)->orderByDesc('rate_date')->value('rate');

        return $rate ? (float) $rate : null;
    }

    /**
     * Foreign-currency balances per ledger up to a date: the amount in the currency and its value in the books.
     * Revaluation lines carry the currency with no foreign amount, so a second revaluation starts from the first.
     */
    public static function foreignBalances(string $date, ?int $ledgerId = null, ?int $currencyId = null, ?int $exceptRevaluation = null, ?float $atRate = null): array
    {
        $rows = DB::table('journal_lines as l')->join('journal_entries as e', 'e.id', '=', 'l.journal_entry_id')
            ->join('ledger_accounts as a', 'a.id', '=', 'l.ledger_account_id')->join('currencies as c', 'c.id', '=', 'l.currency_id')
            ->where('e.date', '<=', $date)->whereNotNull('l.currency_id')->where('c.is_base', 0)
            ->whereIn('a.type', ['Asset', 'Liability'])
            ->when($ledgerId, fn ($q) => $q->where('l.ledger_account_id', $ledgerId))
            ->when($currencyId, fn ($q) => $q->where('l.currency_id', $currencyId))
            // A revaluation being edited is measured without its own entry and reversal.
            ->when($exceptRevaluation, fn ($q) => $q->where(fn ($w) => $w->whereNotIn('e.source_type', ['erp.fxr', 'erp.fxr.back'])
                ->orWhere('e.source_id', '!=', $exceptRevaluation)))
            ->groupBy('l.ledger_account_id', 'l.currency_id', 'a.code', 'a.name', 'a.type', 'c.code')
            ->selectRaw('l.ledger_account_id, l.currency_id, a.code, a.name, a.type, c.code as currency,
                sum(l.fc_debit - l.fc_credit) as fc, sum(l.debit - l.credit) as book')
            ->orderBy('a.code')->get();
        $out = [];
        foreach ($rows as $r) {
            if (abs((float) $r->fc) < 0.005 && abs((float) $r->book) < 0.005) {
                continue;
            }
            $rate = $atRate ?: self::rateOn((int) $r->currency_id, $date);
            $r->fc = round((float) $r->fc, 4);
            $r->book = round((float) $r->book, 2);
            $r->rate = $rate;
            $r->revalued = $rate === null ? null : round($r->fc * $rate, 2);
            $r->difference = $rate === null ? null : round($r->revalued - $r->book, 2);
            $out[] = $r;
        }

        return $out;
    }

    /** Debits and credits of the whole journal: the trial balance must agree. */
    public static function journalTotals(): array
    {
        $t = DB::table('journal_lines')->selectRaw('coalesce(sum(debit),0) d, coalesce(sum(credit),0) c')->first();

        return [round((float) $t->d, 2), round((float) $t->c, 2)];
    }

    /** One ledger's balance in taka up to a date (debit positive). */
    public static function ledgerBalance(string $code, ?string $date = null): float
    {
        $id = LedgerAccount::where('code', $code)->value('id');
        if (! $id) {
            return 0.0;
        }
        $v = DB::table('journal_lines as l')->join('journal_entries as e', 'e.id', '=', 'l.journal_entry_id')
            ->where('l.ledger_account_id', $id)->when($date, fn ($q) => $q->where('e.date', '<=', $date))
            ->selectRaw('coalesce(sum(l.debit - l.credit),0) v')->value('v');
        return round((float) $v, 2);
    }

    /**
     * Income and expense posted by the export side (sources "erp.*") in a period, per ledger, for the profit and
     * loss report: [kind, label, amount], income as credit less debit and expenses as debit less credit.
     */
    public static function exportProfitLines(string $from, string $to): array
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('journal_lines')) {
            return [];
        }
        $out = [];
        foreach (DB::table('journal_lines as l')->join('journal_entries as e', 'e.id', '=', 'l.journal_entry_id')
            ->join('ledger_accounts as a', 'a.id', '=', 'l.ledger_account_id')
            ->where('e.source_type', 'like', 'erp.%')->whereBetween('e.date', [$from, $to])->whereIn('a.type', ['Income', 'Expense'])
            ->groupBy('a.id', 'a.code', 'a.name', 'a.type')->orderBy('a.code')
            ->selectRaw('a.code, a.name, a.type, sum(l.debit) d, sum(l.credit) c')->get() as $r) {
            $amount = $r->type === 'Income' ? (float) $r->c - (float) $r->d : (float) $r->d - (float) $r->c;
            if (abs($amount) > 0.004) {
                $out[] = [$r->type === 'Income' ? 'income' : 'expense', 'Export: '.$r->name, round($amount, 2)];
            }
        }

        return $out;
    }

    /**
     * An order's profit (plan step S49): what the books earned on it (export sales or commission, exchange
     * differences, less claims, short money, bank charges and freight, all posted with the order), and the
     * costs entered in post costing against the plan from the cost sheet. Amounts in taka.
     */
    public static function orderProfit(int $orderId): array
    {
        $books = DB::table('journal_lines as l')->join('journal_entries as e', 'e.id', '=', 'l.journal_entry_id')
            ->join('ledger_accounts as a', 'a.id', '=', 'l.ledger_account_id')
            ->where('l.order_id', $orderId)->whereIn('a.type', ['Income', 'Expense'])
            ->groupBy('a.id', 'a.code', 'a.name', 'a.type')->orderBy('a.code')
            ->selectRaw('a.code, a.name, a.type, sum(l.credit - l.debit) as net')->get()
            ->filter(fn ($r) => abs((float) $r->net) > 0.004)->values();
        $costs = DB::table('post_costings as p')->leftJoin('cost_heads as h', 'h.id', '=', 'p.cost_head_id')
            ->whereNull('p.deleted_at')->where('p.status', 'Active')->where('p.order_id', $orderId)->orderBy('h.name')
            ->get(['p.id', 'h.name as head', 'p.planned', 'p.actual', 'p.exchange_rate', 'p.base_amount', 'p.currency_id']);
        $earned = round((float) $books->sum('net'), 2);
        $planned = round((float) $costs->sum(fn ($c) => (float) $c->planned * (float) ($c->exchange_rate ?: 1)), 2);
        $actual = round((float) $costs->sum('base_amount'), 2);

        return [
            'books' => $books, 'costs' => $costs, 'earned' => $earned, 'planned' => $planned, 'actual' => $actual,
            'profit' => round($earned - $actual, 2),
            'margin' => $earned > 0.004 ? round(($earned - $actual) / $earned * 100, 1) : null,
        ];
    }

    /** Post-costing lines for a direct-export order from its cost sheets, one per cost head, planned only. */
    public static function fillPostCosting(int $orderId): int
    {
        $order = DB::table('orders')->where('id', $orderId)->first();
        // On a buying-house order the cost sheet is the factory's price, not a cost of ours, so nothing is planned from it.
        if (! $order || $order->business_model !== 'direct') {
            return 0;
        }
        $sheets = DB::table('cost_sheets')->whereNull('deleted_at')->where('status', 'Active')
            ->whereIn('style_id', DB::table('order_details')->where('order_id', $orderId)->whereNull('deleted_at')->whereNotNull('style_id')->pluck('style_id'))
            ->orderByDesc('id')->get();
        $made = 0;
        foreach ($sheets->groupBy(fn ($s) => $s->style_id ?? 0)->map->first() as $sheet) {
            $qty = (float) DB::table('order_details')->where('order_id', $orderId)->whereNull('deleted_at')
                ->when($sheet->style_id ?? null, fn ($q) => $q->where('style_id', $sheet->style_id))->sum('qty');
            foreach (DB::table('cost_sheet_items')->where('cost_sheet_id', $sheet->id)->whereNotNull('cost_head_id')
                ->groupBy('cost_head_id')->selectRaw('cost_head_id, sum(amount) as amount')->get() as $item) {
                $planned = round((float) $item->amount * max($qty, 0), 4);
                $row = DB::table('post_costings')->where('order_id', $orderId)->where('cost_head_id', $item->cost_head_id)->first();
                if ($row && ! $row->deleted_at) {
                    continue;
                }
                $rate = (float) ($sheet->exchange_rate ?? 0) ?: (float) ($order->exchange_rate ?? 0) ?: 1;
                \App\Models\Finance\PostCosting::create([
                    'order_id' => $orderId, 'cost_head_id' => $item->cost_head_id, 'planned' => $planned, 'actual' => 0,
                    'currency_id' => $sheet->currency_id ?? $order->currency_id, 'exchange_rate' => $rate,
                    'remarks' => 'From cost sheet '.($sheet->code ?? '#'.$sheet->id), 'status' => 'Active', 'entry_id' => auth('admin')->id(),
                ]);
                $made++;
            }
        }

        return $made;
    }
}
