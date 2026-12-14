<?php

namespace App\Lib;

use App\Models\Account\TaxDeduction;
use App\Models\Account\Account;
use App\Models\Account\BankReconciliation;
use App\Models\Account\Cheque;
use App\Models\Admin;
use App\Models\Expense\Expense;
use App\Models\HR\Employee;
use App\Models\Order\Order;
use App\Models\Order\Purchse;
use App\Models\Order\Quotation;
use App\Models\Service\ServiceInvoice;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * What the dashboard shows — Step 6 of docs/service-and-banking-plan.md.
 *
 * The old page was one long row of counters in no order of importance, several
 * of them raw `sum('amount')` over a payment table, and it said nothing about
 * the accounting built in the eleven steps of docs/accounting-plan.md.
 *
 * This is the same page asked a different question: what does somebody open it
 * to find out? Five answers, in the order they are wanted —
 *
 *   Money        what we have, what is owed to us, what we owe
 *   This month   trading and profit, against last month
 *   Needs you    the things that are waiting for a person
 *   Trading      the documents
 *   People       the headcounts
 *
 * **Every figure comes from the authority that owns it** — `User::receivable()`,
 * `ProfitLoss`, `Cheques::summary()`, `InventoryValue`, `EmployeeRequests` —
 * never recounted here. A dashboard that disagrees with the report behind it is
 * worse than no dashboard, and a second copy of a formula is how that happens.
 *
 * Every card carries the url of the screen behind it, so a figure that looks
 * wrong can be opened rather than argued about.
 */
class Dashboard
{
    /** Heavy figures are remembered for a few minutes; a dashboard is a glance. */
    public const CACHE_SECONDS = 300;

    /** Rows in each of the four lists. Enough to act on, short enough to read. */
    public const LIST_LIMIT = 8;

    /**
     * Cash book modules that mean "a customer paid us": order payment, due
     * payment, return refund received, settlement, advance. Shared by the month
     * card and the twelve-month trend so the last column of the chart equals
     * the card above it.
     */
    public const COLLECTION_MODULES = [2, 11, 15, 17, 34];

    public static function build(): array
    {
        $now = Carbon::now();

        return [
            'money'     => self::money(),
            'month'     => self::month($now),
            'attention' => self::attention(),
            'charts'    => self::charts($now),
            'lists'     => self::lists($now),
            'trading'   => self::trading($now),
            'people'    => self::people(),
            'generated' => $now,
        ];
    }

    public static function forget(): void
    {
        $now    = Carbon::now();
        $before = $now->copy()->subMonthNoOverflow();

        Cache::forget(self::profitKey($now->copy()->startOfMonth(), $now->copy()->endOfMonth()));
        Cache::forget(self::profitKey($before->copy()->startOfMonth(), $before));
        Cache::forget(self::profitKey($before->copy()->startOfMonth(), $before->copy()->endOfMonth()));
        Cache::forget('dashboard.stock');
        Cache::forget('dashboard.trend');
        Cache::forget('dashboard.expense');
    }

    private static function profitKey(Carbon $from, Carbon $to): string
    {
        return 'dashboard.profit.' . $from->format('Y-m-d') . '.' . $to->format('d');
    }

    // --------------------------------------------------------------- the money

    private static function money(): array
    {
        $accounts   = Account::where('status', 'Active')->get(['id', 'title', 'main_balance']);

        // Tax withheld at source is a claim, not cash.
        [$tax, $accounts] = $accounts->partition(fn ($a) => in_array($a->title, TaxDeduction::holdingTitles(), true));
        $held       = round((float) $accounts->sum('main_balance'), 2);
        $withheld   = round((float) $tax->sum('main_balance'), 2);

        $customerIds = User::where('type', 'customer')->pluck('id')->all();
        $supplierIds = User::where('type', 'supplier')->pluck('id')->all();

        // The bulk maps, so this is a handful of queries and not one per party.
        $receivables = User::receivableMapFor($customerIds);
        $owedToUs    = round((float) array_sum($receivables['receivable']), 2);
        $advances    = round((float) array_sum($receivables['advance']), 2);
        $weOwe       = round((float) array_sum(User::payableMapFor($supplierIds)), 2);

        $cheques = Cheques::installed() ? Cheques::summary() : null;
        $service = round((float) ServiceInvoice::query()->where('status', '!=', 'Deleted')
            ->where('approval_status', 'Approved')->sum('service_due'), 2);

        $cards = [
            self::card('In the bank and in hand', $held, 'success', 'bi-wallet2', 'admin.account.index', true,
                $accounts->count() . ' active account(s)'),
            self::card('Customers owe us', $owedToUs, 'warning', 'bi-person-badge', 'admin.customers.all', true),
            self::card('We owe suppliers', $weOwe, 'danger', 'bi-truck', 'admin.suppliers.all', true),
            self::card('Service bills unpaid', $service, 'info', 'bi-tools', 'admin.serviceinvoice.index', true),
        ];

        if (abs($withheld) > 0.009) {
            $cards[] = self::card('Tax withheld at source', $withheld, 'neutral', 'bi-percent',
                'admin.reports.taxdeduction', true, 'VAT and AIT, not cash');
        }

        if ($advances > 0.009) {
            $cards[] = self::card('Customer advances held', $advances, 'neutral', 'bi-piggy-bank',
                'admin.customeradvance.index', true, 'money taken before it was earned');
        }

        if ($cheques) {
            $cards[] = self::card('Cheques not yet cleared',
                $cheques['incoming_open']['amount'] - $cheques['outgoing_open']['amount'],
                'brand', 'bi-cash-stack', 'admin.cheque.index', true,
                $cheques['incoming_open']['count'] . ' in, ' . $cheques['outgoing_open']['count'] . ' out');
        }

        return $cards;
    }

    // ---------------------------------------------------------------- the month

    private static function month(Carbon $now): array
    {
        $thisMonth = self::period($now->copy()->startOfMonth(), $now->copy()->endOfMonth());
        // A month still running is compared with the same days of the month
        // before, never with the whole of it.
        $before    = $now->copy()->subMonthNoOverflow();
        $partial   = !$now->isLastOfMonth();
        $lastMonth = self::period($before->copy()->startOfMonth(),
            $partial ? $before->copy()->endOfDay() : $before->copy()->endOfMonth());
        $versus    = $partial ? 'the same days last month' : 'last month';

        $cards = [];

        foreach ([
            ['Sales', 'sales', 'brand', 'bi-cart-check', 'admin.order.index'],
            ['Collected', 'collected', 'success', 'bi-cash-coin', 'admin.orderpayment.index'],
            ['Expenses', 'expense', 'danger', 'bi-receipt-cutoff', 'admin.expense.index'],
            ['Profit', 'profit', 'info', 'bi-graph-up-arrow', 'admin.reports.profitloss'],
        ] as [$label, $key, $tone, $icon, $route]) {
            $cards[] = self::card($label, $thisMonth[$key], $tone, $icon, $route, true,
                self::against($thisMonth[$key], $lastMonth[$key], $versus));
        }

        return ['cards' => $cards, 'this' => $thisMonth, 'last' => $lastMonth,
            'label' => $now->format('F Y'), 'previous' => $now->copy()->subMonthNoOverflow()->format('F Y')];
    }

    /**
     * One month's trading, read from the reports that own each figure.
     *
     * `ProfitLoss` is the authority on sales and profit; it is also the
     * expensive one, so it is remembered for a few minutes. Collections are
     * cash in, which is a different question from sales and comes from the
     * cash book.
     */
    private static function period(Carbon $from, Carbon $to): array
    {
        $key = self::profitKey($from, $to);

        $figures = Cache::remember($key, self::CACHE_SECONDS, function () use ($from, $to) {
            $report = ProfitLoss::build($from->format('Y-m-d'), $to->format('Y-m-d'));

            return [
                'sales'   => round((float) $report['sales']['net'], 2),
                'expense' => round((float) ($report['cost']['net'] + $report['expense_total']), 2),
                'profit'  => round((float) $report['net'], 2),
            ];
        });

        // Cash actually received, from the cash book — the one place every
        // receipt lands, whatever module wrote it.
        $figures['collected'] = round((float) DB::table('transaction_histories')
            ->whereNull('deleted_at')
            ->where('cdf_type', 'credit')
            ->whereIn('module_id', self::COLLECTION_MODULES)
            ->whereBetween('date', [$from->format('Y-m-d'), $to->format('Y-m-d')])
            ->sum('amount'), 2);

        return $figures;
    }

    /** "up 12% on last month", or nothing when there is nothing to compare. */
    private static function against(float $now, float $before, string $versus = 'last month'): ?string
    {
        if (abs($before) < 0.009) {
            return $now > 0.009 ? 'nothing in ' . $versus : null;
        }

        $change = round(($now - $before) / abs($before) * 100);

        if (abs($change) < 1) {
            return 'about the same as ' . $versus;
        }

        return ($change > 0 ? 'up ' : 'down ') . abs($change) . '% on ' . $versus;
    }

    // ------------------------------------------------------------- needs a person

    /**
     * The things waiting for somebody, worst first.
     *
     * Only real checks: every one of these is a number somebody has to act on,
     * and an empty list means there is genuinely nothing to do. A dashboard
     * that always has something red on it trains people to ignore red.
     */
    private static function attention(): array
    {
        $items = [];

        // The books disagreeing with themselves outranks everything else.
        if (Journal::installed() && ($broken = TrialBalance::brokenEntries())) {
            $items[] = self::alert('danger', 'bi-exclamation-octagon',
                count($broken) . ' journal entr' . (count($broken) === 1 ? 'y does' : 'ies do') . ' not balance',
                'The trial balance names them.', 'admin.reports.trialbalance');
        }

        if (Cheques::installed() && ($stuck = Cheque::awaitingReversal()->count())) {
            $items[] = self::alert('danger', 'bi-x-circle',
                $stuck . ' bounced cheque' . ($stuck === 1 ? '' : 's') . ' still on the books',
                'The payment behind each has to come off.', 'admin.cheque.index', ['awaiting_reversal' => 1]);
        }

        $requests = array_sum(EmployeeRequests::counts());

        if ($requests) {
            $items[] = self::alert('warning', 'bi-inbox',
                $requests . ' request' . ($requests === 1 ? '' : 's') . ' waiting for a decision',
                'Leave, advances, claims, quotations and service bills.', 'admin.employeerequest.index');
        }

        $overdue = Order::query()->where('status', '!=', 'Deleted')
            ->where('order_due', '>', 0.009)
            ->whereDate('date', '<', Carbon::now()->subDays(30)->format('Y-m-d'))
            ->count();

        if ($overdue) {
            $items[] = self::alert('warning', 'bi-hourglass-bottom',
                $overdue . ' order' . ($overdue === 1 ? '' : 's') . ' unpaid for over a month',
                'Oldest first on the customer list.', 'admin.customers.all');
        }

        if (Cheques::installed() && ($toDeposit = Cheque::where('status', Cheque::PENDING)
            ->where('direction', 'in')
            ->whereDate('cheque_date', '<=', Carbon::now()->format('Y-m-d'))->count())) {
            $items[] = self::alert('info', 'bi-bank',
                $toDeposit . ' cheque' . ($toDeposit === 1 ? '' : 's') . ' ready to deposit',
                'Dated today or earlier and not yet in the bank.', 'admin.cheque.index',
                ['status' => Cheque::PENDING, 'direction' => 'in']);
        }

        // An account nobody has agreed with its statement for two months.
        if (self::hasTable('bank_reconciliations')) {
            $agreed = Reconciliation::lastAgreed();

            // Only a bank account has a statement to agree with: cash is
            // counted, and the tax holding accounts have neither.
            $banks = Account::where('status', 'Active')
                ->whereNotIn('title', TaxDeduction::holdingTitles())
                ->whereNotNull('account_number')->whereNotIn('account_number', ['', '0'])
                ->get(['id', 'title']);

            foreach ($banks as $account) {
                $last = $agreed[$account->id] ?? null;

                if (!$last || !$last['closed'] || $last['days'] > 60) {
                    $items[] = self::alert('info', 'bi-list-check',
                        $account->title . ($last && $last['closed']
                            ? ' last agreed ' . $last['days'] . ' days ago'
                            : ' has never been reconciled'),
                        'Tick it off against the bank statement.', 'admin.reconciliation.create',
                        ['account_id' => $account->id]);
                }
            }
        }

        if ($year = FinancialYears::current()) {
            if (!$year->closed_at && Carbon::parse($year->end_date)->isPast()) {
                $items[] = self::alert('info', 'bi-calendar-check',
                    'The financial year to ' . Carbon::parse($year->end_date)->format('d M Y') . ' is over',
                    'It can be closed once the checklist is clear.', 'admin.yearend.index');
            }
        }

        $openReconciliations = self::hasTable('bank_reconciliations')
            ? BankReconciliation::open()->count() : 0;

        if ($openReconciliations) {
            $items[] = self::alert('info', 'bi-pencil-square',
                $openReconciliations . ' reconciliation' . ($openReconciliations === 1 ? '' : 's') . ' half finished',
                'Somebody started ticking and stopped.', 'admin.reconciliation.index', ['state' => 'open']);
        }

        return $items;
    }

    // --------------------------------------------------------------- the charts

    /**
     * Three pictures, each answering a question a number cannot.
     *
     * Chart forms follow the `dataviz` skill: a line for change over time, bars
     * on one baseline for magnitude, and no donut — a donut cannot be read to a
     * figure, and every one of these is money somebody has to act on.
     */
    private static function charts(Carbon $now): array
    {
        return [
            'trend'   => self::trend($now),
            'ageing'  => self::ageing(),
            'expense' => self::expenseByCategory($now),
        ];
    }

    /**
     * Twelve months of sales against collections.
     *
     * Two measures of the same thing in the same unit, so they share one axis —
     * never a second scale. **Sales uses `ProfitLoss::salesExpression()`**, the
     * same rule the Profit & Loss report applies, and subtracts returns the same
     * way, so the current month's column equals the figure in the card above it.
     * Collections come from the cash book, exactly as `period()` reads them.
     */
    private static function trend(Carbon $now): array
    {
        return Cache::remember('dashboard.trend', self::CACHE_SECONDS, function () use ($now) {
            $start = $now->copy()->startOfMonth()->subMonthsNoOverflow(11);

            $months = [];
            for ($at = $start->copy(); $at <= $now; $at->addMonthNoOverflow()) {
                $months[$at->format('Y-m')] = [
                    'key'       => $at->format('Y-m'),
                    'label'     => $at->format('M'),
                    'full'      => $at->format('F Y'),
                    'sales'     => 0.0,
                    'collected' => 0.0,
                ];
            }

            $from = $start->format('Y-m-d');
            $to   = $now->copy()->endOfMonth()->format('Y-m-d');

            $invoiced = DB::table('orders')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->whereNull('status')->orWhere('status', '!=', 'Deleted'))
                ->whereBetween('date', [$from, $to])
                ->groupBy(DB::raw("DATE_FORMAT(date, '%Y-%m')"))
                ->pluck(DB::raw('SUM(' . ProfitLoss::salesExpression() . ')'), DB::raw("DATE_FORMAT(date, '%Y-%m')"));

            // Returns are dated by when they were entered, which is what
            // ProfitLoss does — not by the order they came off.
            $returned = DB::table('order_returns')
                ->whereNull('deleted_at')
                ->whereBetween('created_at', [$from . ' 00:00:00', $to . ' 23:59:59'])
                ->groupBy(DB::raw("DATE_FORMAT(created_at, '%Y-%m')"))
                ->pluck(DB::raw('SUM(' . ProfitLoss::salesExpression() . ')'), DB::raw("DATE_FORMAT(created_at, '%Y-%m')"));

            $collected = DB::table('transaction_histories')
                ->whereNull('deleted_at')
                ->where('cdf_type', 'credit')
                ->whereIn('module_id', self::COLLECTION_MODULES)
                ->whereBetween('date', [$from, $to])
                ->groupBy(DB::raw("DATE_FORMAT(date, '%Y-%m')"))
                ->pluck(DB::raw('SUM(amount)'), DB::raw("DATE_FORMAT(date, '%Y-%m')"));

            foreach ($months as $key => $month) {
                $months[$key]['sales'] = round((float) ($invoiced[$key] ?? 0) - (float) ($returned[$key] ?? 0), 2);
                $months[$key]['collected'] = round((float) ($collected[$key] ?? 0), 2);
            }

            return array_values($months);
        });
    }

    /**
     * How old the money owed to us is.
     *
     * `orders.order_due` is already what is left on an invoice after
     * `CustomerBalance` has spread the due payments over it, so the buckets are
     * just those figures grouped by the age of the invoice. The rest —
     * **almost all of it here** — is customer opening balances carried in from
     * before the books, which have no invoice and therefore no age. That gets
     * its own bucket rather than being dropped or dated to the opening day: a
     * receivable that is 99% brought forward is the single most useful thing
     * this chart can say.
     *
     * The buckets add up to `User::receivable()` by construction, because the
     * brought-forward figure is the remainder after the invoices.
     */
    private static function ageing(): array
    {
        $today = Carbon::now()->startOfDay();

        $customerIds = User::where('type', 'customer')->pluck('id')->all();
        $total = round((float) array_sum(User::receivableMapFor($customerIds)['receivable']), 2);

        $bands = [
            ['label' => '0–30 days', 'days' => 30],
            ['label' => '31–60 days', 'days' => 60],
            ['label' => '61–90 days', 'days' => 90],
            ['label' => 'Over 90 days', 'days' => null],
        ];

        $buckets = array_map(fn ($band) => $band + ['amount' => 0.0, 'orders' => 0], $bands);
        $invoiced = 0.0;

        $open = Order::query()->where('status', '!=', 'Deleted')
            ->where('order_due', '>', 0.009)
            ->get(['id', 'date', 'order_due']);

        foreach ($open as $order) {
            $age = $today->diffInDays(Carbon::parse($order->date)->startOfDay(), false) * -1;
            $due = round((float) $order->order_due, 2);
            $invoiced += $due;

            foreach ($buckets as $i => $bucket) {
                if ($bucket['days'] === null || $age <= $bucket['days']) {
                    $buckets[$i]['amount'] = round($buckets[$i]['amount'] + $due, 2);
                    $buckets[$i]['orders']++;
                    break;
                }
            }
        }

        // The remainder, not a second count of the opening column — so the
        // bands plus this always equal the receivable the cards and the ledger
        // show.
        $broughtForward = round($total - $invoiced, 2);

        return [
            'total'    => $total,
            'invoiced' => round($invoiced, 2),
            'opening'  => $broughtForward,
            // Deliberately NOT a fifth band. Brought-forward money has no
            // invoice and therefore no age, and here it is 99% of the balance —
            // put it on the same scale and all four real bands render as a
            // 0%-wide bar. It is stated as a figure beneath them instead, on
            // its own, where it is the more useful fact anyway.
            'opening_share' => $total > 0.009 ? round($broughtForward / $total * 100) : 0,
            'buckets'  => $buckets,
            'url'      => self::url('admin.reports.receivableageing'),
        ];
    }

    /** Where the money went, from the report that owns operating cost. */
    private static function expenseByCategory(Carbon $now): array
    {
        return Cache::remember('dashboard.expense', self::CACHE_SECONDS, function () use ($now) {
            $from = $now->copy()->startOfYear()->format('Y-m-d');
            $to   = $now->copy()->endOfYear()->format('Y-m-d');

            $report = OperatingCost::build($from, $to);

            $rows = collect($report['rows'])
                ->map(fn ($row) => ['label' => $row['account']->name, 'amount' => round((float) $row['total'], 2)])
                ->filter(fn ($row) => abs($row['amount']) > 0.009)
                ->sortByDesc('amount')
                ->values();

            // Past seven bars nobody reads the tail, and a generated eighth
            // colour is indistinguishable from the others anyway.
            $head = $rows->take(7);
            $tail = $rows->slice(7);

            if ($tail->count()) {
                $head = $head->push(['label' => 'Other (' . $tail->count() . ')', 'amount' => round((float) $tail->sum('amount'), 2)]);
            }

            return [
                'rows'  => $head->values()->all(),
                'total' => round((float) $rows->sum('amount'), 2),
                'label' => $now->format('Y'),
                'url'   => self::url('admin.reports.operatingcost'),
            ];
        });
    }

    // ---------------------------------------------------------------- the lists

    /**
     * Four short lists: who owes us, who we buy most from, who buys most, and
     * what sells.
     *
     * Eight rows each. A dashboard list is a starting point for a phone call,
     * not a report — the link at its head opens the real one.
     */
    private static function lists(Carbon $now): array
    {
        return [
            'due'       => self::topDueCustomers(),
            'customers' => self::topSalesCustomers($now),
            'owed'      => self::topSuppliersOwed(),
            'products'  => self::topProducts($now),
        ];
    }

    /** Who owes us the most, and how long the oldest unpaid invoice has sat. */
    private static function topDueCustomers(): array
    {
        $customers = User::where('type', 'customer')->get(['id', 'name', 'company_name', 'mobile']);
        $map = User::receivableMapFor($customers->pluck('id')->all())['receivable'];

        $oldest = DB::table('orders')
            ->whereNull('deleted_at')
            ->where(fn ($q) => $q->whereNull('status')->orWhere('status', '!=', 'Deleted'))
            ->where('order_due', '>', 0.009)
            ->groupBy('customer_id')
            ->pluck(DB::raw('MIN(date)'), 'customer_id');

        $today = Carbon::now()->startOfDay();

        return $customers
            ->map(function ($customer) use ($map, $oldest, $today) {
                $since = $oldest[$customer->id] ?? null;

                return [
                    'id'     => $customer->id,
                    'name'   => $customer->company_name ?: $customer->name,
                    'detail' => self::secondLine($customer),
                    'amount' => round((float) ($map[$customer->id] ?? 0), 2),
                    'days'   => $since ? (int) $today->diffInDays(Carbon::parse($since)->startOfDay()) : null,
                    'url'    => self::url('admin.customers.ledger', ['id' => $customer->id]),
                ];
            })
            ->filter(fn ($row) => $row['amount'] > 0.009)
            ->sortByDesc('amount')
            ->take(self::LIST_LIMIT)
            ->values()->all();
    }

    /** Who we owe the most, from the one supplier-due formula. */
    private static function topSuppliersOwed(): array
    {
        $suppliers = User::where('type', 'supplier')->get(['id', 'name', 'company_name', 'mobile']);
        $map = User::payableMapFor($suppliers->pluck('id')->all());

        return $suppliers
            ->map(fn ($supplier) => [
                'id'     => $supplier->id,
                'name'   => $supplier->company_name ?: $supplier->name,
                'detail' => self::secondLine($supplier),
                'amount' => round((float) ($map[$supplier->id] ?? 0), 2),
                'days'   => null,
                'url'    => self::url('admin.suppliers.ledger', ['id' => $supplier->id])
                    ?: self::url('admin.suppliers.all'),
            ])
            ->filter(fn ($row) => $row['amount'] > 0.009)
            ->sortByDesc('amount')
            ->take(self::LIST_LIMIT)
            ->values()->all();
    }

    /** Who bought the most this year, by the Profit & Loss definition of a sale. */
    private static function topSalesCustomers(Carbon $now): array
    {
        $rows = DB::table('orders')
            ->join('users', 'users.id', '=', 'orders.customer_id')
            ->whereNull('orders.deleted_at')
            ->where(fn ($q) => $q->whereNull('orders.status')->orWhere('orders.status', '!=', 'Deleted'))
            ->whereBetween('orders.date', [$now->copy()->startOfYear()->format('Y-m-d'), $now->copy()->endOfYear()->format('Y-m-d')])
            ->groupBy('orders.customer_id', 'users.name', 'users.company_name')
            ->orderByDesc(DB::raw('SUM(' . ProfitLoss::salesExpression('orders.') . ')'))
            ->limit(self::LIST_LIMIT)
            ->get([
                'orders.customer_id',
                'users.name',
                'users.company_name',
                DB::raw('SUM(' . ProfitLoss::salesExpression('orders.') . ') as sales'),
                DB::raw('COUNT(*) as orders'),
            ]);

        return $rows->map(fn ($row) => [
            'id'     => $row->customer_id,
            'name'   => $row->company_name ?: $row->name,
            'detail' => $row->orders . ' order' . ($row->orders == 1 ? '' : 's'),
            'amount' => round((float) $row->sales, 2),
            'days'   => null,
            'url'    => self::url('admin.customers.ledger', ['id' => $row->customer_id]),
        ])->all();
    }

    /** What sold the most this year, by value. */
    private static function topProducts(Carbon $now): array
    {
        $rows = DB::table('order_details')
            ->join('orders', 'orders.id', '=', 'order_details.order_id')
            ->join('products', 'products.id', '=', 'order_details.product_id')
            ->whereNull('orders.deleted_at')
            ->whereNull('order_details.deleted_at')
            ->where(fn ($q) => $q->whereNull('orders.status')->orWhere('orders.status', '!=', 'Deleted'))
            ->whereBetween('orders.date', [$now->copy()->startOfYear()->format('Y-m-d'), $now->copy()->endOfYear()->format('Y-m-d')])
            ->groupBy('order_details.product_id', 'products.name')
            ->orderByDesc(DB::raw('SUM(order_details.amount)'))
            ->limit(self::LIST_LIMIT)
            ->get([
                'order_details.product_id',
                'products.name',
                DB::raw('SUM(order_details.amount) as sales'),
                DB::raw('SUM(order_details.qty) as qty'),
            ]);

        return $rows->map(fn ($row) => [
            'id'     => $row->product_id,
            'name'   => $row->name,
            'detail' => rtrim(rtrim(number_format((float) $row->qty, 2), '0'), '.') . ' sold',
            'amount' => round((float) $row->sales, 2),
            'days'   => null,
            'url'    => self::url('admin.product.index'),
        ])->all();
    }

    /**
     * The line under the name: the person, or failing that the phone number.
     *
     * Most rows here carry the company in `company_name` and the same words
     * again in `name`, and a list that prints a name twice is a list nobody
     * reads the second line of.
     */
    private static function secondLine(User $party): ?string
    {
        $company = trim((string) $party->company_name);
        $person  = trim((string) $party->name);

        if ($company !== '' && $person !== '' && mb_strtolower($person) !== mb_strtolower($company)) {
            return $person;
        }

        return trim((string) $party->mobile) ?: null;
    }

    // -------------------------------------------------------------- the trading

    private static function trading(Carbon $now): array
    {
        $month = [$now->copy()->startOfMonth()->format('Y-m-d'), $now->copy()->endOfMonth()->format('Y-m-d')];

        $stock = Cache::remember('dashboard.stock', self::CACHE_SECONDS,
            fn () => round(InventoryValue::total(), 2));

        return [
            self::card('Orders this month',
                Order::where('status', '!=', 'Deleted')->whereBetween('date', $month)->count(),
                'brand', 'bi-cart-check', 'admin.order.index'),
            self::card('Open quotations',
                Quotation::active()->approved()->where('status', 'Pending')->count(),
                'info', 'bi-file-earmark-text', 'admin.quotation.index', false, 'waiting on the customer'),
            self::card('Purchases this month',
                Purchse::whereBetween('date', $month)->count(),
                'neutral', 'bi-box-seam', 'admin.purchase.index'),
            self::card('Stock at cost', $stock, 'success', 'bi-boxes', 'admin.reports.inventoryvalue', true,
                'FIFO, from the movements'),
        ];
    }

    // --------------------------------------------------------------- the people

    private static function people(): array
    {
        return [
            self::card('Customers', User::where('type', 'customer')->count(), 'neutral', 'bi-person-badge', 'admin.customers.all'),
            self::card('Suppliers', User::where('type', 'supplier')->count(), 'neutral', 'bi-truck', 'admin.suppliers.all'),
            self::card('Employees', Employee::active()->count(), 'neutral', 'bi-person-workspace', 'admin.employee.index'),
            self::card('Admin users', Admin::count(), 'neutral', 'bi-shield-lock', 'admin.staff.index'),
        ];
    }

    // --------------------------------------------------------------- the pieces

    private static function card(string $label, $value, string $tone, string $icon,
        ?string $route = null, bool $money = false, ?string $hint = null): array
    {
        return [
            'label' => $label,
            'value' => $value,
            'tone'  => $tone,
            'icon'  => $icon,
            'url'   => $route ? self::url($route) : null,
            'money' => $money,
            'hint'  => $hint,
        ];
    }

    private static function alert(string $tone, string $icon, string $what, string $why,
        ?string $route = null, array $params = []): array
    {
        return [
            'tone' => $tone,
            'icon' => $icon,
            'what' => $what,
            'why'  => $why,
            'url'  => $route ? self::url($route, $params) : null,
        ];
    }

    /** Remembered for the request; the dashboard asks more than once. */
    private static function hasTable(string $table): bool
    {
        static $known = [];

        return $known[$table] ??= \Illuminate\Support\Facades\Schema::hasTable($table);
    }

    /**
     * A card whose screen does not exist links nowhere rather than throwing.
     *
     * The dashboard names a lot of routes; one renamed route should grey out a
     * link, not take the whole page down.
     */
    /**
     * Null for a route that does not exist — and for one this admin cannot
     * reach, which is the same thing from where they are sitting. Since
     * App\Lib\PermissionPolicy took the restricted screens away from the Staff
     * role, a card linking to one of them was a card that bounced you back to
     * the dashboard you clicked it from.
     */
    private static function url(string $route, array $params = []): ?string
    {
        if (!\Illuminate\Support\Facades\Route::has($route) || !adminCan($route)) {
            return null;
        }

        return route($route, $params);
    }
}
