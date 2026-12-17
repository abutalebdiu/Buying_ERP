<?php

namespace App\Lib;

use App\Models\Account\FinancialYear;
use Illuminate\Support\Facades\DB;

/**
 * The balance sheet and the income statement — Step 6 of
 * docs/accounting-plan.md.
 *
 * Both are built from `App\Lib\TrialBalance`, not from the journal directly,
 * so the three reports can never disagree with each other: whatever the trial
 * balance says an account holds is what these two say it holds.
 *
 * The income statement is in the shape that was asked for:
 *
 *     Revenue − Cost of Goods Sold         = Gross Profit
 *     Gross Profit − Operating Expenses    = Operating Profit
 *     + Other Income − Non-operating costs = Net Profit Before Tax
 *
 * Profit has not been closed to Retained Earnings until Step 11 runs, so the
 * balance sheet shows it on its own line in Equity. Without that the two sides
 * would never meet.
 */
class FinancialStatements
{
    /** Chart subtypes, in the order each statement reads them. */
    public const REVENUE       = 'Direct Income';
    public const OTHER_INCOME  = 'Other Income';
    public const COGS          = 'Cost of Goods Sold';
    public const OPERATING     = 'Operating Expense';
    public const NON_OPERATING = 'Non-operating Expense';

    // ================================================================== balance sheet

    /**
     * What the business owns and owes on one day.
     *
     * @param  string|null  $compare  an earlier date to show beside it
     */
    public static function balanceSheet(string $asAt, ?string $compare = null): array
    {
        $asAt    = substr($asAt, 0, 10);
        $compare = $compare ? substr($compare, 0, 10) : self::previousYearEnd($asAt);

        $now  = self::positionAt($asAt);
        $then = $compare ? self::positionAt($compare) : null;

        $assets      = round($now['Asset'], 2);
        $liabilities = round($now['Liability'], 2);
        $equity      = round($now['Equity'], 2);
        $profit      = round($now['profit'], 2);

        return [
            'as_at'       => $asAt,
            'compare'     => $compare,
            'sections'    => [
                'Assets'      => self::section($now, $then, 'Asset', ['Current Asset', 'Fixed Asset']),
                'Liabilities' => self::section($now, $then, 'Liability', ['Current Liability', 'Long-term Liability']),
                'Equity'      => self::equitySection($now, $then),
            ],
            'assets'      => $assets,
            'liabilities' => $liabilities,
            'equity'      => round($equity + $profit, 2),
            'profit'      => $profit,
            'difference'  => round($assets - $liabilities - $equity - $profit, 2),
            'balanced'    => abs($assets - $liabilities - $equity - $profit) < Journal::TOLERANCE,
            'previous'    => $then ? [
                'assets'      => round($then['Asset'], 2),
                'liabilities' => round($then['Liability'], 2),
                'equity'      => round($then['Equity'] + $then['profit'], 2),
            ] : null,
        ];
    }

    /**
     * Every account's cumulative balance up to a date, signed so each type
     * reads positive: assets debit, liabilities and equity credit.
     */
    private static function positionAt(string $asAt): array
    {
        $from   = FinancialYears::openingDate() ?: '1970-01-01';
        $report = TrialBalance::build($from, $asAt, ['leaves' => true, 'used' => false]);

        $out = ['Asset' => 0.0, 'Liability' => 0.0, 'Equity' => 0.0, 'Income' => 0.0, 'Expense' => 0.0,
            'rows' => [], 'profit' => 0.0];

        foreach ($report['rows'] as $row) {
            $account = $row['account'];
            $net     = round($row['closing_debit'] - $row['closing_credit'], 2);

            // Liabilities, equity and income are natural credits; show them
            // the way a reader expects rather than as negative debits.
            $shown = in_array($account->type, ['Asset', 'Expense'], true) ? $net : -$net;

            $out[$account->type ?? ''] += $shown;
            $out['rows'][$account->id] = ['account' => $account, 'amount' => round($shown, 2)];
        }

        // Nothing has been closed to Retained Earnings yet, so the year's
        // profit is still sitting in the income and expense accounts.
        $out['profit'] = round($out['Income'] - $out['Expense'], 2);

        return $out;
    }

    private static function section(array $now, ?array $then, string $type, array $subtypes): array
    {
        $groups = [];

        foreach ($subtypes as $subtype) {
            $rows = [];

            foreach ($now['rows'] as $id => $row) {
                if ($row['account']->type !== $type || ($row['account']->subtype ?: $subtypes[0]) !== $subtype) {
                    continue;
                }

                $rows[] = [
                    'account'  => $row['account'],
                    'amount'   => $row['amount'],
                    'previous' => $then['rows'][$id]['amount'] ?? 0.0,
                ];
            }

            if (!$rows) {
                continue;
            }

            $groups[$subtype] = [
                'rows'     => $rows,
                'total'    => round(array_sum(array_column($rows, 'amount')), 2),
                'previous' => round(array_sum(array_column($rows, 'previous')), 2),
            ];
        }

        return [
            'groups'   => $groups,
            'total'    => round(array_sum(array_column($groups, 'total')), 2),
            'previous' => round(array_sum(array_column($groups, 'previous')), 2),
        ];
    }

    /** Equity, plus the profit that has not been closed into it yet. */
    private static function equitySection(array $now, ?array $then): array
    {
        $section = self::section($now, $then, 'Equity', ['Equity']);

        $section['profit'] = round($now['profit'], 2);
        $section['profit_previous'] = round($then['profit'] ?? 0, 2);
        $section['total'] = round($section['total'] + $section['profit'], 2);
        $section['previous'] = round($section['previous'] + $section['profit_previous'], 2);

        return $section;
    }

    /** The end of the financial year before the one this date falls in. */
    private static function previousYearEnd(string $asAt): ?string
    {
        $year = FinancialYears::for($asAt);

        if (!$year) {
            return null;
        }

        $before = FinancialYear::where('end_date', '<', $year->start_date->format('Y-m-d'))
            ->orderByDesc('end_date')->first();

        return $before?->end_date->format('Y-m-d');
    }

    // ================================================================== income statement

    /**
     * What was earned and spent between two dates.
     *
     * @param  bool  $compare  also work out the same period a year earlier
     */
    public static function incomeStatement(string $from, string $to, bool $compare = true): array
    {
        $from = substr($from, 0, 10);
        $to   = substr($to, 0, 10);

        $now = self::performance($from, $to);

        $previous = null;

        if ($compare) {
            $earlier = [date('Y-m-d', strtotime($from . ' -1 year')), date('Y-m-d', strtotime($to . ' -1 year'))];
            $previous = self::performance($earlier[0], $earlier[1]) + ['from' => $earlier[0], 'to' => $earlier[1]];
        }

        return $now + ['from' => $from, 'to' => $to, 'previous' => $previous];
    }

    /**
     * What hand-written entries did to the profit in a period.
     *
     * The Profit & Loss report is built from the source tables — orders,
     * expenses, payroll — so it cannot see a manual journal entry at all. That
     * is not a disagreement, it is the whole point of a manual entry, and the
     * check between the two reports has to allow for it or it would cry wolf
     * every time somebody posts a correction.
     */
    public static function manualProfitEffect(string $from, string $to): float
    {
        $effect = DB::table('journal_lines')
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->join('ledger_accounts', 'ledger_accounts.id', '=', 'journal_lines.ledger_account_id')
            ->where('journal_entries.is_manual', true)
            ->whereIn('ledger_accounts.type', ['Income', 'Expense'])
            ->whereBetween('journal_entries.date', [substr($from, 0, 10), substr($to, 0, 10)])
            ->selectRaw('COALESCE(SUM(journal_lines.credit - journal_lines.debit), 0) AS effect')
            ->value('effect');

        return round((float) $effect, 2);
    }

    private static function performance(string $from, string $to): array
    {
        $report = TrialBalance::build($from, $to, ['leaves' => true, 'used' => false]);

        $buckets = [
            self::REVENUE       => [],
            self::OTHER_INCOME  => [],
            self::COGS          => [],
            self::OPERATING     => [],
            self::NON_OPERATING => [],
        ];

        foreach ($report['rows'] as $row) {
            $account = $row['account'];
            $subtype = $account->subtype;

            if (!array_key_exists($subtype ?? '', $buckets)) {
                continue;
            }

            // Only what moved in the period — this is a statement about it.
            $moved = round($row['debit'] - $row['credit'], 2);
            $shown = $account->type === 'Income' ? -$moved : $moved;

            if (abs($shown) < Journal::TOLERANCE) {
                continue;
            }

            $buckets[$subtype][] = ['account' => $account, 'amount' => $shown];
        }

        $total = fn (string $key) => round(array_sum(array_column($buckets[$key], 'amount')), 2);

        $revenue   = $total(self::REVENUE);
        $cogs      = $total(self::COGS);
        $gross     = round($revenue - $cogs, 2);
        $operating = $total(self::OPERATING);
        $operated  = round($gross - $operating, 2);
        $other     = $total(self::OTHER_INCOME);
        $nonOp     = $total(self::NON_OPERATING);

        return [
            'lines'            => $buckets,
            'revenue'          => $revenue,
            'cogs'             => $cogs,
            'gross_profit'     => $gross,
            'operating_cost'   => $operating,
            'operating_profit' => $operated,
            'other_income'     => $other,
            'non_operating'    => $nonOp,
            'net_profit'       => round($operated + $other - $nonOp, 2),
        ];
    }
}
