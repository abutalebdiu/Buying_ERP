<?php

namespace App\Lib;

use App\Models\Account\LedgerAccount;
use Illuminate\Support\Facades\DB;

/**
 * The cash flow statement (IAS 7), by the direct method.
 *
 * Cash is every account under 1110 Cash & Bank. An entry that moves cash moves
 * it by exactly the opposite of its other lines, so each of those lines says
 * where the money came from or went. Adding them by account therefore equals
 * the change in cash by construction; a transfer between two cash accounts
 * nets to nothing.
 *
 *   Investing  — fixed assets, and the gain or loss when one is sold
 *   Financing  — equity, long-term loans, and the interest on borrowing
 *   Operating  — everything else
 *
 * The opening entry is not a flow: whatever cash it brought in is part of the
 * opening balance.
 */
class CashFlow
{
    public const OPENING_SOURCE = 'opening.balances';

    public const SECTIONS = [
        'operating' => 'Operating Activities',
        'investing' => 'Investing Activities',
        'financing' => 'Financing Activities',
    ];

    public static function build(string $from, string $to): array
    {
        $from = substr($from, 0, 10);
        $to   = substr($to, 0, 10);

        $cashIds  = self::cashIds();
        $accounts = LedgerAccount::get()->keyBy('id');

        $period = fn () => DB::table('journal_lines AS l')
            ->join('journal_entries AS e', 'e.id', '=', 'l.journal_entry_id')
            ->whereBetween('e.date', [$from, $to]);

        // cash held before the period, plus what the opening entry brought in
        $opening = (float) DB::table('journal_lines AS l')
            ->join('journal_entries AS e', 'e.id', '=', 'l.journal_entry_id')
            ->whereIn('l.ledger_account_id', $cashIds)
            ->where(fn ($q) => $q->where('e.date', '<', $from)
                ->orWhere(fn ($w) => $w->where('e.source_type', self::OPENING_SOURCE)->whereBetween('e.date', [$from, $to])))
            ->selectRaw('COALESCE(SUM(l.debit - l.credit), 0) AS net')->value('net');

        $closing = (float) DB::table('journal_lines AS l')
            ->join('journal_entries AS e', 'e.id', '=', 'l.journal_entry_id')
            ->whereIn('l.ledger_account_id', $cashIds)
            ->where('e.date', '<=', $to)
            ->selectRaw('COALESCE(SUM(l.debit - l.credit), 0) AS net')->value('net');

        $flows = $period()
            ->where(fn ($q) => $q->whereNull('e.source_type')->orWhere('e.source_type', '!=', self::OPENING_SOURCE))
            ->whereIn('e.id', $period()->whereIn('l.ledger_account_id', $cashIds)->select('e.id'))
            ->whereNotIn('l.ledger_account_id', $cashIds)
            ->groupBy('l.ledger_account_id')
            ->selectRaw('l.ledger_account_id AS account, COALESCE(SUM(l.credit - l.debit), 0) AS amount')
            ->get();

        $sections = [];

        foreach (self::SECTIONS as $key => $label) {
            $sections[$key] = ['label' => $label, 'rows' => [], 'total' => 0.0];
        }

        foreach ($flows as $flow) {
            $account = $accounts[$flow->account];
            $amount  = round((float) $flow->amount, 2);

            if (abs($amount) < Journal::TOLERANCE) {
                continue;
            }

            $key = self::section($account);
            $sections[$key]['rows'][] = ['account' => $account, 'amount' => $amount];
            $sections[$key]['total'] = round($sections[$key]['total'] + $amount, 2);
        }

        foreach ($sections as $key => $section) {
            usort($sections[$key]['rows'], fn ($a, $b) => strcmp($a['account']->code, $b['account']->code));
        }

        $net     = round(array_sum(array_column($sections, 'total')), 2);
        $opening = round($opening, 2);
        $closing = round($closing, 2);

        return [
            'from'       => $from,
            'to'         => $to,
            'sections'   => $sections,
            'net'        => $net,
            'opening'    => $opening,
            'closing'    => $closing,
            'difference' => round($closing - $opening - $net, 2),
            'balanced'   => abs($closing - $opening - $net) < Journal::TOLERANCE,
        ];
    }

    /** The Cash & Bank accounts. */
    public static function cashIds(): array
    {
        $parent = LedgerAccount::where('code', ChartOfAccounts::CASH_AND_BANK)->first();

        return $parent ? GeneralLedger::leafIds($parent) : [];
    }

    private static function section(LedgerAccount $account): string
    {
        if (($account->type === 'Asset' && $account->subtype === 'Fixed Asset')
            || in_array($account->code, [ChartOfAccounts::DISPOSAL_GAIN, ChartOfAccounts::DISPOSAL_LOSS], true)) {
            return 'investing';
        }

        if ($account->type === 'Equity' || $account->subtype === 'Long-term Liability'
            || $account->code === ChartOfAccounts::INTEREST_EXPENSE) {
            return 'financing';
        }

        return 'operating';
    }
}
