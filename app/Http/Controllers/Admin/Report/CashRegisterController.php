<?php

namespace App\Http\Controllers\Admin\Report;

use App\Http\Controllers\Controller;
use App\Models\Account\Account;
use App\Traits\PrintTrait;
use App\Traits\ProcessByDate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Cash Register: opening balance, the period's movements day by day, closing balance.
 *
 * Reads the module tables directly and merges them — deposits, order payments,
 * salaries, withdrawals, transfers and the rest each contribute one column.
 *
 * The source list below is not invented: it mirrors Account::balance() table for
 * table and sign for sign. That method IS the definition of an account balance in
 * this system, so building the register from the same set means the closing
 * balance and the account balances can never disagree.
 *
 * Two groups:
 *
 *   SOURCES                       the tables balance() has a method of its own for, copied here
 *   Account::otherMovementSources() payroll payments, borrowings and fixed assets. NOT copied: this
 *                                 reads the very list balance() sums, so a source added there appears
 *                                 here by construction. Their columns are shown only in a period in
 *                                 which they moved, so the grid stays the width it was.
 *
 * A source here must apply EXACTLY the filters its balance() method applies — the loan and salary
 * advance rows below carry the status filters Account::loan() and salaryadvance() carry, and they sum
 * `amount` (what left the account), not `total_amount` (which adds interest that never did). The
 * register used to differ on both and on the whole second group, and closed 500.00 short of the
 * accounts with nothing to say so (RPT-01 of docs/audit-2026-12-02.md).
 * `docs/tools/verify_cash_register.php` asserts the two agree, source by source.
 */
class CashRegisterController extends Controller
{
    use ProcessByDate, PrintTrait;

    public $from;
    public $to;

    /**
     * Every table that moves money, mirroring Account::balance().
     *
     *   table    physical table name
     *   amount   the column that is summed
     *   date     the business date column
     *   dateSql  (optional) a SQL expression for the business date, where it is not a plain
     *            column of this table — an expense payment is dated by its expense
     *   account  the column that ties the row to an account — 'from_account_id'
     *            for the outgoing leg of a transfer
     *   where    extra equality filters, matching Account::balance()
     *   notIn    columns that must not hold these values, matching Account::balance()
     *   query    (the other-movement sources only) a closure giving a fresh Eloquent query, scopes and all
     */
    private const SOURCES = [
        // ---- money in -------------------------------------------------------
        'income' => [
            ['label' => 'Sales Payment',        'table' => 'order_payments',                'amount' => 'amount',       'date' => 'date'],
            ['label' => 'Customer Due Receive', 'table' => 'customer_due_payments',         'amount' => 'amount',       'date' => 'date'],
            ['label' => 'Customer Advance',     'table' => 'customer_advances',             'amount' => 'amount',       'date' => 'date'],
            ['label' => 'Deposit',              'table' => 'deposits',                      'amount' => 'amount',       'date' => 'date'],
            ['label' => 'Purchase Return',      'table' => 'purchase_return_payments',      'amount' => 'amount',       'date' => 'date'],
            ['label' => 'Service Payment',      'table' => 'service_invoice_payments',      'amount' => 'amount',       'date' => 'date'],
            ['label' => 'Cash Advance Return',  'table' => 'return_cash_advances',          'amount' => 'amount',       'date' => 'date'],
            ['label' => 'Transfer In',          'table' => 'account_transfers',             'amount' => 'amount',       'date' => 'date',       'account' => 'account_id'],
            ['label' => 'Settlement (+)',       'table' => 'settlements',                   'amount' => 'amount',       'date' => 'date', 'where' => ['type' => 'Plus']],

            // VAT/AIT deducted at source. Not cash — it lands in its own holding
            // account, never in a bank account — but Account::balance() counts it,
            // so the register has to as well or the two stop reconciling.
            ['label' => 'Tax Deducted at Source', 'table' => 'tax_deductions',              'amount' => 'amount',       'date' => 'date'],
        ],

        // ---- money out ------------------------------------------------------
        'expense' => [
            ['label' => 'Supplier Payment',     'table' => 'order_supplier_payments',       'amount' => 'amount',       'date' => 'date'],
            ['label' => 'Supplier Due Payment', 'table' => 'supplier_due_payments',         'amount' => 'amount',       'date' => 'date'],
            ['label' => 'Supplier Advance',     'table' => 'supplier_advances',             'amount' => 'amount',       'date' => 'date'],
            // Dated as the cash book dates it (ExpensePaymentHistory::ledgerSpec): by the EXPENSE's date. The payment row
            // has no date of its own, and its `created_at` is when somebody keyed it in — which put a payment for a March
            // expense, entered in November, into November's register (RPT-02).
            ['label' => 'Expense',              'table' => 'expense_payment_histories',     'amount' => 'amount',       'date' => 'created_at',
                'dateSql' => 'COALESCE((SELECT `expenses`.`date` FROM `expenses` WHERE `expenses`.`id` = `expense_payment_histories`.`expense_id`), DATE(`expense_payment_histories`.`created_at`))'],
            ['label' => 'Sales Return',         'table' => 'order_return_payments',         'amount' => 'amount',       'date' => 'date'],
            // SalaryPaymentHistory::ledgerSpec(): its own date, or the day it was entered if it has none.
            ['label' => 'Salary',               'table' => 'salary_payment_histories',      'amount' => 'amount',       'date' => 'date',
                'dateSql' => 'COALESCE(`salary_payment_histories`.`date`, DATE(`salary_payment_histories`.`created_at`))'],
            // Account::salaryadvance() and Account::loan(): a request still waiting, refused or removed
            // never left the account. And a loan is the sum handed over; the interest on top is owed, not paid.
            ['label' => 'Salary Advance',       'table' => 'salary_advances',               'amount' => 'amount',       'date' => 'date',
                'notIn' => ['status' => ['Pending', 'Cancel', 'Deleted']]],
            ['label' => 'Employee Loan',        'table' => 'loans',                         'amount' => 'amount',       'date' => 'date',
                'notIn' => ['status' => ['Pending', 'Rejected', 'Deleted']]],
            ['label' => 'Conveyance Allowance', 'table' => 'conveyance_allowance_payments', 'amount' => 'amount',       'date' => 'date'],
            ['label' => 'Cash Advance Deposit', 'table' => 'deposit_cash_advances',         'amount' => 'amount',       'date' => 'date',       'where' => ['type' => 'Regular']],
            ['label' => 'Withdraw',             'table' => 'withdrawals',                   'amount' => 'amount',       'date' => 'date'],
            ['label' => 'Transfer Out',         'table' => 'account_transfers',             'amount' => 'amount',       'date' => 'date',       'account' => 'from_account_id'],
            ['label' => 'Settlement (−)',       'table' => 'settlements',                   'amount' => 'amount',       'date' => 'date', 'where' => ['type' => 'Minus']],
        ],
    ];

    /**
     * Shown for information, never added to the totals.
     *
     * Sales Value is what was invoiced, not what was collected — it is not cash
     * and must not move the balance. It sits in the grid because a register is
     * read alongside "how much did we actually sell", which is exactly how the
     * printed register this was modelled on uses it. It has no account_id, so it
     * is dropped when the report is filtered to one account.
     */
    private const INFORMATIONAL = [
        ['label' => 'Sales Value', 'table' => 'orders', 'amount' => 'totalamount', 'date' => 'date', 'account' => false, 'sales' => true],
    ];

    /**
     * The date window is resolved from the INJECTED request in the action, not
     * from the global request() in a constructor the way the older report
     * controllers do it. Same result over HTTP, but it does not depend on the
     * container's `request` binding still pointing at the right request.
     */
    protected function resolveRange(Request $request): void
    {
        [$this->from, $this->to] = $this->processByDateRange($request);
    }

    public function cashregister(Request $request)
    {
        $this->resolveRange($request);

        $data = $this->build($request);
        $data['range_date'] = $this->from . 'to' . $this->to;

        if (isset($request->print_type) && $request->print_type != '') {
            return $this->print($request, 'cashregister', $data);
        }

        return view('report.cashregister.index', $data);
    }

    protected function build(Request $request): array
    {
        $accountId = $request->account_id ? (int) $request->account_id : null;

        // A sale is not tied to an account, so the informational column only
        // makes sense across all of them.
        $informational = $accountId ? [] : self::INFORMATIONAL;

        $incomeColumns  = array_column(self::SOURCES['income'], 'label');
        $expenseColumns = array_column(self::SOURCES['expense'], 'label');
        $infoColumns    = array_column($informational, 'label');

        // date => [ 'income' => [label => amount], 'expense' => [...], 'info' => [...] ]
        $byDate = [];

        foreach (['income', 'expense'] as $side) {
            foreach (self::SOURCES[$side] as $source) {
                foreach ($this->dailyTotals($source, $accountId) as $date => $total) {
                    $byDate[$date][$side][$source['label']] = $total;
                }
            }
        }

        // Payroll payments, borrowings and fixed assets. They are in the balance whether or not they moved
        // this month, so they are in the opening and closing figures always; they get a COLUMN only when
        // something moved, or the grid would carry ten permanently empty ones.
        foreach ($this->otherSources() as $source) {
            $totals = array_filter($this->dailyTotals($source, $accountId), fn ($t) => abs($t) > 0.004);

            if (!$totals) {
                continue;
            }

            $side = $source['side'];
            ${$side . 'Columns'}[] = $source['label'];

            foreach ($totals as $date => $total) {
                $byDate[$date][$side][$source['label']] = $total;
            }
        }

        foreach ($informational as $source) {
            foreach ($this->dailyTotals($source, $accountId) as $date => $total) {
                $byDate[$date]['info'][$source['label']] = $total;
            }
        }

        ksort($byDate);

        $opening = $this->openingBalance($accountId);

        $running = $opening;
        $rows    = [];
        $totals  = ['income' => [], 'expense' => [], 'info' => [], 'income_sum' => 0.0, 'expense_sum' => 0.0];

        foreach ($byDate as $date => $sides) {
            $incomeSum  = array_sum($sides['income'] ?? []);
            $expenseSum = array_sum($sides['expense'] ?? []);
            $running += $incomeSum - $expenseSum;

            foreach (['income', 'expense', 'info'] as $side) {
                foreach (($sides[$side] ?? []) as $label => $amount) {
                    $totals[$side][$label] = ($totals[$side][$label] ?? 0) + $amount;
                }
            }
            $totals['income_sum']  += $incomeSum;
            $totals['expense_sum'] += $expenseSum;

            $rows[] = [
                'date'        => $date,
                'income'      => $sides['income'] ?? [],
                'expense'     => $sides['expense'] ?? [],
                'info'        => $sides['info'] ?? [],
                'income_sum'  => $incomeSum,
                'expense_sum' => $expenseSum,
                'balance'     => $running,
            ];
        }

        return [
            'accounts'       => Account::orderBy('title')->get(['id', 'title']),
            'accountId'      => $accountId,
            'account'        => $accountId ? Account::find($accountId) : null,
            'from'           => substr($this->from, 0, 10),
            'to'             => substr($this->to, 0, 10),
            'infoColumns'    => $infoColumns,
            'incomeColumns'  => $incomeColumns,
            'expenseColumns' => $expenseColumns,
            'rows'           => $rows,
            'totals'         => $totals,
            'openingBalance' => $opening,
            'closingBalance' => $running,
            'netMovement'    => $totals['income_sum'] - $totals['expense_sum'],
        ];
    }

    /**
     * One source table, summed per day across the period.
     *
     * @return array<string, float> date (Y-m-d) => amount
     */
    protected function dailyTotals(array $source, ?int $accountId): array
    {
        $dateColumn = $source['date'];

        // The business date: an expression where the source needs one, else its date column. A source that
        // names no date of its own is bucketed by the day the row was written, which is the only date it has.
        $dateExpression = $source['dateSql'] ?? ($dateColumn === 'created_at'
            ? 'DATE(`created_at`)'
            : "`{$dateColumn}`");

        $rows = $this->sourceQuery($source, $accountId)
            ->whereBetween(DB::raw($dateExpression), [$this->from, $this->to])
            ->selectRaw("{$dateExpression} AS d, SUM(" . $this->amountSql($source) . ") AS total")
            ->groupBy("d")   // the alias: a subquery in the select list is not recognised as the same expression under ONLY_FULL_GROUP_BY
            ->pluck('total', 'd')
            ->all();

        $out = [];
        foreach ($rows as $date => $total) {
            // MySQL hands a DATE back as Y-m-d already; normalise anyway so the
            // created_at sources key the same way the date ones do.
            $out[substr((string) $date, 0, 10)] = (float) $total;
        }

        return $out;
    }

    /**
     * Balance carried in from before the period — last month's closing balance
     * when the period is a month.
     *
     * Starts from the accounts' own opening_balance, because Account::balance()
     * does, and then applies everything that moved before `from`.
     */
    protected function openingBalance(?int $accountId): float
    {
        $balance = (float) Account::where('status', 'Active')
            ->when($accountId, fn ($q) => $q->where('id', $accountId))
            ->sum('opening_balance');

        $before = substr($this->from, 0, 10);

        $sources = [];

        foreach (['income', 'expense'] as $side) {
            foreach (self::SOURCES[$side] as $source) {
                $sources[] = $source + ['side' => $side];
            }
        }

        foreach (array_merge($sources, $this->otherSources()) as $source) {
            $sign = $source['side'] === 'income' ? 1 : -1;

            $balance += $sign * (float) $this->sourceQuery($source, $accountId)
                ->whereRaw('DATE(' . ($source['dateSql'] ?? ('`' . $source['date'] . '`')) . ') < ?', [$before])
                ->sum(DB::raw($this->amountSql($source)));
        }

        return $balance;
    }

    /**
     * The sources Account::balance() reads through otherMovements(), in this report's shape. The list itself
     * lives on Account, so there is one definition of it.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function otherSources(): array
    {
        return array_map(fn (array $other) => [
            'label'   => $other['label'],
            'query'   => $other['query'],
            'amount'  => $other['amount'] ?? 'amount',
            'date'    => $other['date'],
            'account' => $other['account'] ?? 'account_id',
            'side'    => $other['sign'] > 0 ? 'income' : 'expense',
        ], Account::otherMovementSources());
    }

    /** The summed column, or SQL expression, ready to put in a query. */
    private function amountSql(array $source): string
    {
        // A bare column is quoted; an expression (the fixed asset price x quantity) is already SQL.
        return str_contains($source['amount'], '(') ? $source['amount'] : '`' . $source['amount'] . '`';
    }

    /** A source's base query, with its account filter and any fixed where clauses. */
    protected function sourceQuery(array $source, ?int $accountId)
    {
        // The shared sources bring their own Eloquent query, so a model's scopes (soft deletes) apply as
        // they do in Account::balance().
        $query = isset($source['query']) ? ($source['query'])() : DB::table($source['table']);

        foreach (($source['where'] ?? []) as $column => $value) {
            $query->where($column, $value);
        }

        // Orders are sales only where the books count them as sales (Order::scopeCountedAsSales()).
        if (!empty($source['sales']) && ! \App\Support\Finance::ordersPostSales()) {
            $query->whereRaw('1 = 0');
        }

        foreach (($source['notIn'] ?? []) as $column => $values) {
            $query->whereNotIn($column, $values);
        }

        // `account => false` marks a source with no account at all (the informational sales value).
        $account = array_key_exists('account', $source) ? $source['account'] : 'account_id';

        if ($account === false) {
            return $query;
        }

        if ($accountId) {
            $query->where($account, $accountId);
        } else {
            // Across all accounts, a row with no account is in nobody's balance, so it is not in the
            // register either. This also drops the account-less leg of a transfer: the two legs of one
            // cancel out, which is right — moving money between your own accounts is not income or
            // expense. Both legs are still listed so the movement is visible.
            $query->whereNotNull($account);
        }

        return $query;
    }
}
