<?php

namespace App\Lib;

use App\Models\Account\JournalEntry;
use App\Models\Account\LedgerAccount;
use Illuminate\Support\Facades\DB;

/**
 * The trial balance — Step 5 of docs/accounting-plan.md.
 *
 * Every account, with what it carried into the period, what moved during it,
 * and what it carries out. The two columns must add to the same figure; if
 * they ever do not, something has written the journal without going through
 * `App\Lib\Journal`, and the report says so rather than quietly printing a
 * wrong number.
 *
 * Opening and closing are shown **net, on the account's own side** — an asset
 * with 5,000 debit and 2,000 credit opens at 3,000 Dr, not both. The period
 * columns are gross, because what moved in a period is a real fact about it.
 */
class TrialBalance
{
    /**
     * @return array{
     *   from: string, to: string, rows: array, totals: array,
     *   difference: float, balanced: bool, broken: array, entries: int
     * }
     */
    public static function build(string $from, string $to, array $options = []): array
    {
        $from = substr($from, 0, 10);
        $to   = substr($to, 0, 10);

        $opening = self::sums(null, date('Y-m-d', strtotime($from . ' -1 day')));
        $period  = self::sums($from, $to);

        $accounts = LedgerAccount::tree();
        $byParent = $accounts->groupBy('parent_id');

        // A group's figures are its descendants', so totals read down the tree.
        $rolled = [];

        $roll = function (LedgerAccount $account) use (&$roll, $byParent, $opening, $period, &$rolled): array {
            $own = [
                'opening_debit'  => $opening[$account->id]['debit'] ?? 0.0,
                'opening_credit' => $opening[$account->id]['credit'] ?? 0.0,
                'debit'          => $period[$account->id]['debit'] ?? 0.0,
                'credit'         => $period[$account->id]['credit'] ?? 0.0,
            ];

            foreach ($byParent->get($account->id, collect()) as $child) {
                foreach ($roll($child) as $key => $value) {
                    $own[$key] += $value;
                }
            }

            return $rolled[$account->id] = array_map(fn ($v) => round($v, 2), $own);
        };

        foreach ($accounts->where('depth', 0) as $root) {
            $roll($root);
        }

        $rows    = [];
        $totals  = ['opening_debit' => 0.0, 'opening_credit' => 0.0, 'debit' => 0.0, 'credit' => 0.0,
            'closing_debit' => 0.0, 'closing_credit' => 0.0];
        $leaves  = !empty($options['leaves']);
        $used    = !empty($options['used']);

        foreach ($accounts as $account) {
            $figures = $rolled[$account->id] ?? ['opening_debit' => 0, 'opening_credit' => 0, 'debit' => 0, 'credit' => 0];

            // Net each side onto the account's own, so a balance is one number.
            [$openingDebit, $openingCredit] = self::onSide(
                $figures['opening_debit'] - $figures['opening_credit'], $account->debitNormal());
            [$closingDebit, $closingCredit] = self::onSide(
                $figures['opening_debit'] - $figures['opening_credit'] + $figures['debit'] - $figures['credit'],
                $account->debitNormal());

            $row = $figures + [
                'account'        => $account,
                'opening_debit'  => $openingDebit,
                'opening_credit' => $openingCredit,
                'closing_debit'  => $closingDebit,
                'closing_credit' => $closingCredit,
                'quiet'          => abs($figures['opening_debit']) + abs($figures['opening_credit'])
                    + abs($figures['debit']) + abs($figures['credit']) < Journal::TOLERANCE,
            ];

            if (($leaves && $account->is_group) || ($used && $row['quiet'])) {
                continue;
            }

            $rows[] = $row;

            // Only the leaves are added up; a group would count them twice.
            if (!$account->is_group) {
                foreach (['opening_debit', 'opening_credit', 'debit', 'credit', 'closing_debit', 'closing_credit'] as $key) {
                    $totals[$key] += $row[$key];
                }
            }
        }

        $totals = array_map(fn ($v) => round($v, 2), $totals);

        return [
            'from'       => $from,
            'to'         => $to,
            'rows'       => $rows,
            'totals'     => $totals,
            'difference' => round($totals['closing_debit'] - $totals['closing_credit'], 2),
            'balanced'   => abs($totals['closing_debit'] - $totals['closing_credit']) < Journal::TOLERANCE
                && abs($totals['debit'] - $totals['credit']) < Journal::TOLERANCE,
            'broken'     => self::brokenEntries(),
            'entries'    => JournalEntry::whereBetween('date', [$from, $to])->count(),
        ];
    }

    /** Debit and credit sums per account over a window; either bound may be open. */
    private static function sums(?string $from, ?string $to): array
    {
        $rows = DB::table('journal_lines')
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->when($from, fn ($q) => $q->where('journal_entries.date', '>=', $from))
            ->when($to, fn ($q) => $q->where('journal_entries.date', '<=', $to))
            ->groupBy('journal_lines.ledger_account_id')
            ->selectRaw('journal_lines.ledger_account_id AS account,
                COALESCE(SUM(journal_lines.debit), 0) AS debit,
                COALESCE(SUM(journal_lines.credit), 0) AS credit')
            ->get();

        $out = [];

        foreach ($rows as $row) {
            $out[(int) $row->account] = [
                'debit'  => round((float) $row->debit, 2),
                'credit' => round((float) $row->credit, 2),
            ];
        }

        return $out;
    }

    /** A net figure on the account's normal side. @return array{0: float, 1: float} */
    private static function onSide(float $net, bool $debitNormal): array
    {
        $net = round($net, 2);

        if (abs($net) < Journal::TOLERANCE) {
            return [0.0, 0.0];
        }

        // A debit-normal account holding a credit balance is shown as a credit,
        // because that is what it is — hiding it would hide a real problem.
        return $net > 0 ? [$net, 0.0] : [0.0, -$net];
    }

    /**
     * Entries whose own debits and credits differ.
     *
     * Should always be empty: `Journal` refuses to write one. The report looks
     * anyway, because a trial balance that cannot detect its own corruption is
     * not worth printing.
     */
    public static function brokenEntries(): array
    {
        return DB::table('journal_entries')
            ->leftJoin('journal_lines', 'journal_lines.journal_entry_id', '=', 'journal_entries.id')
            ->groupBy('journal_entries.id', 'journal_entries.entry_no', 'journal_entries.date')
            ->havingRaw('ABS(COALESCE(SUM(journal_lines.debit), 0) - COALESCE(SUM(journal_lines.credit), 0)) > 0.005')
            ->selectRaw('journal_entries.id, journal_entries.entry_no, journal_entries.date,
                COALESCE(SUM(journal_lines.debit), 0) AS debit, COALESCE(SUM(journal_lines.credit), 0) AS credit')
            ->get()->all();
    }
}
