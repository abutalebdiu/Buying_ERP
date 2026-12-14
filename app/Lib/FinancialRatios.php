<?php

namespace App\Lib;

use App\Models\Account\LedgerAccount;
use Illuminate\Support\Facades\DB;

/**
 * Return on investment, and the ratios around it — Step 8 of
 * docs/accounting-plan.md.
 *
 * Every figure comes from the statements, which come from the trial balance,
 * which comes from the journal. Nothing here recounts anything: if a ratio
 * looks wrong, the account behind it is wrong, and the report says which
 * account that is so it can be followed back.
 *
 * **ROI here is the product margin** — that was the answer to Step 0 Q4. The
 * capital ratios are kept beside it because a balance sheet without them tells
 * you what you own but not whether it is working.
 */
class FinancialRatios
{
    public static function build(string $from, string $to): array
    {
        $from = substr($from, 0, 10);
        $to   = substr($to, 0, 10);

        $income  = FinancialStatements::incomeStatement($from, $to, false);
        $closing = self::position($to);
        $opening = self::position(date('Y-m-d', strtotime($from . ' -1 day')));

        $averageEquity    = self::average($opening['equity'], $closing['equity']);
        $averageInventory = self::average($opening['inventory'], $closing['inventory']);
        $capitalEmployed  = round($closing['equity'] + $closing['long_term'], 2);
        $days             = max(1, (int) ((strtotime($to) - strtotime($from)) / 86400) + 1);

        $ratios = [
            [
                'name'    => 'Return on Capital Employed',
                'formula' => 'Operating profit ÷ (equity + long-term loans)',
                'value'   => self::percent($income['operating_profit'], $capitalEmployed),
                'unit'    => '%',
                'parts'   => [$income['operating_profit'], $capitalEmployed],
                'note'    => 'What the money in the business earned before interest.',
            ],
            [
                'name'    => 'Return on Equity',
                'formula' => 'Net profit ÷ average equity',
                'value'   => self::percent($income['net_profit'], $averageEquity),
                'unit'    => '%',
                'parts'   => [$income['net_profit'], $averageEquity],
                'note'    => 'What the owner\'s own money earned.',
            ],
            [
                'name'    => 'Gross Margin',
                'formula' => 'Gross profit ÷ revenue',
                'value'   => self::percent($income['gross_profit'], $income['revenue']),
                'unit'    => '%',
                'parts'   => [$income['gross_profit'], $income['revenue']],
                'note'    => 'What is left of a sale after the goods it was made of.',
            ],
            [
                'name'    => 'Operating Margin',
                'formula' => 'Operating profit ÷ revenue',
                'value'   => self::percent($income['operating_profit'], $income['revenue']),
                'unit'    => '%',
                'parts'   => [$income['operating_profit'], $income['revenue']],
                'note'    => 'What is left after running the business as well.',
            ],
            [
                'name'    => 'Current Ratio',
                'formula' => 'Current assets ÷ current liabilities',
                'value'   => self::ratio($closing['current_assets'], $closing['current_liabilities']),
                'unit'    => 'x',
                'parts'   => [$closing['current_assets'], $closing['current_liabilities']],
                'note'    => 'Under 1 means short-term bills outrun short-term money.',
            ],
            [
                'name'    => 'Receivable Days',
                'formula' => 'Receivable ÷ revenue × days in the period',
                'value'   => $income['revenue'] > 0
                    ? round($closing['receivable'] / $income['revenue'] * $days, 1) : null,
                'unit'    => 'days',
                'parts'   => [$closing['receivable'], $income['revenue']],
                'note'    => 'How long customers take to pay.',
            ],
            [
                'name'    => 'Inventory Turnover',
                'formula' => 'Cost of goods sold ÷ average inventory',
                'value'   => self::ratio($income['cogs'], $averageInventory),
                'unit'    => 'x',
                'parts'   => [$income['cogs'], $averageInventory],
                'note'    => 'How many times the stock was sold and replaced.',
            ],
        ];

        return [
            'from'    => $from,
            'to'      => $to,
            'ratios'  => $ratios,
            'income'  => $income,
            'closing' => $closing,
            'opening' => $opening,
            'capital' => self::capitalAccount($from, $to),
            'margin'  => self::productMargin($from, $to),
        ];
    }

    /**
     * Money the owner put in and took out, and what is left.
     *
     * Deposits and withdrawals already record this — a deposit credits
     * Owner's Capital, a withdrawal debits Drawings — so there is no separate
     * table of capital transactions. One would double-count the same money.
     */
    public static function capitalAccount(string $from, string $to): array
    {
        $movement = function (string $code) use ($from, $to) {
            $id = LedgerAccount::where('code', $code)->value('id');

            $row = DB::table('journal_lines')
                ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
                ->where('journal_lines.ledger_account_id', $id)
                ->whereBetween('journal_entries.date', [$from, $to])
                ->selectRaw('COALESCE(SUM(journal_lines.debit), 0) d, COALESCE(SUM(journal_lines.credit), 0) c')
                ->first();

            $before = DB::table('journal_lines')
                ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
                ->where('journal_lines.ledger_account_id', $id)
                ->where('journal_entries.date', '<', $from)
                ->selectRaw('COALESCE(SUM(journal_lines.credit - journal_lines.debit), 0) AS net')
                ->value('net');

            return [
                'opening' => round((float) $before, 2),
                'in'      => round((float) $row->c, 2),
                'out'     => round((float) $row->d, 2),
                'closing' => round((float) $before + (float) $row->c - (float) $row->d, 2),
            ];
        };

        $capital  = $movement(ChartOfAccounts::CAPITAL);
        $drawings = $movement(ChartOfAccounts::DRAWINGS);

        return [
            'capital'  => $capital,
            'drawings' => $drawings,
            // Drawings is an equity account that normally sits on the debit
            // side, so what it holds reduces what the owner has in.
            'net'      => round($capital['closing'] + $drawings['closing'], 2),
        ];
    }

    /**
     * Profit by product — the answer to "what is my return?".
     *
     * `App\Lib\ProfitLoss` already shares each invoice's discount over its
     * lines, so these add up to the report's gross profit. Margin is added
     * here, which is what makes one product comparable with another.
     */
    public static function productMargin(string $from, string $to): array
    {
        $report = ProfitLoss::build($from, $to);
        $out    = [];

        foreach (['products', 'categories', 'brands'] as $kind) {
            $rows = array_map(function ($row) {
                $row['margin'] = $row['sales'] > 0 ? round($row['profit'] / $row['sales'] * 100, 1) : null;

                return $row;
            }, $report[$kind]);

            $out[$kind] = $rows;
        }

        $out['total'] = [
            'sales'  => $report['sales']['net'],
            'cost'   => $report['cost']['net'],
            'profit' => $report['gross'],
            'margin' => $report['sales']['net'] > 0
                ? round($report['gross'] / $report['sales']['net'] * 100, 1) : null,
        ];

        return $out;
    }

    /** The balance sheet figures the ratios are built from. */
    private static function position(string $asAt): array
    {
        $sheet = FinancialStatements::balanceSheet($asAt, null);

        $group = function (array $section, string $subtype) {
            return round((float) ($section['groups'][$subtype]['total'] ?? 0), 2);
        };

        $account = function (string $code) use ($asAt) {
            $id = LedgerAccount::where('code', $code)->value('id');

            return round((float) DB::table('journal_lines')
                ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
                ->where('journal_lines.ledger_account_id', $id)
                ->where('journal_entries.date', '<=', $asAt)
                ->selectRaw('COALESCE(SUM(journal_lines.debit - journal_lines.credit), 0) AS net')
                ->value('net'), 2);
        };

        return [
            'as_at'               => $asAt,
            'assets'              => $sheet['assets'],
            'equity'              => $sheet['equity'],
            'current_assets'      => $group($sheet['sections']['Assets'], 'Current Asset'),
            'current_liabilities' => $group($sheet['sections']['Liabilities'], 'Current Liability'),
            'long_term'           => $group($sheet['sections']['Liabilities'], 'Long-term Liability'),
            'receivable'          => $account(ChartOfAccounts::RECEIVABLE),
            'inventory'           => $account(ChartOfAccounts::INVENTORY),
        ];
    }

    private static function average(float $a, float $b): float
    {
        // One side missing means there is only one figure to go on.
        if (abs($a) < Journal::TOLERANCE) {
            return round($b, 2);
        }

        return round(($a + $b) / 2, 2);
    }

    private static function percent(float $top, float $bottom): ?float
    {
        return abs($bottom) < Journal::TOLERANCE ? null : round($top / $bottom * 100, 2);
    }

    private static function ratio(float $top, float $bottom): ?float
    {
        return abs($bottom) < Journal::TOLERANCE ? null : round($top / $bottom, 2);
    }
}
