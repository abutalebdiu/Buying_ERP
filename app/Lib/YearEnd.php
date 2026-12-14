<?php

namespace App\Lib;

use App\Models\Account\FinancialYear;
use App\Models\Account\JournalEntry;
use App\Models\Account\LedgerAccount;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Closing a financial year — Step 11 of docs/accounting-plan.md, and only
 * safe because Steps 1 to 10 came first.
 *
 * Closing does three things, in order:
 *
 *   1. every income and expense account is emptied into **3300 Retained
 *      Earnings**, so the next year starts counting profit from nothing;
 *   2. the year is marked Closed, which Step 2's lock already respects;
 *   3. nothing else — the balance sheet accounts simply carry on, because
 *      they are cumulative by nature and the trial balance reads them from
 *      the start of the books.
 *
 * Reopening deletes the closing entry, so a second close cannot count the
 * same profit twice.
 */
class YearEnd
{
    public const SOURCE = 'year.closing';

    /**
     * Everything that should be put right before closing.
     *
     * Each item is a real check against the data, not a reminder to look —
     * a checklist nobody can tick without fixing something.
     *
     * @return array<int, array{key: string, label: string, count: int, detail: string, blocking: bool}>
     */
    public static function checklist(FinancialYear $year): array
    {
        $from = $year->start_date->format('Y-m-d');
        $to   = $year->end_date->format('Y-m-d');

        $items = [];

        $items[] = self::item('unbalanced', 'Journal entries that do not balance',
            count(TrialBalance::brokenEntries()),
            'The engine refuses these, so any at all means something wrote the tables directly.', true);

        $items[] = self::item('unposted_documents', 'Documents with no journal entry',
            count(DocumentJournal::pending()),
            'Run php artisan accounting:backfill --apply.', true);

        $items[] = self::item('unposted_cash', 'Cash book rows with no journal entry',
            count(CashJournal::unposted()),
            'Run php artisan accounting:backfill --apply.', true);

        $trial = TrialBalance::build($from, $to);
        $items[] = self::item('trial_balance', 'Trial balance out of step',
            $trial['balanced'] ? 0 : 1,
            $trial['balanced'] ? 'Debits equal credits.'
                : 'Out by ' . number_format(abs($trial['difference']), 2) . '.', true);

        $sheet = FinancialStatements::balanceSheet($to);
        $items[] = self::item('balance_sheet', 'Balance sheet does not meet',
            $sheet['balanced'] ? 0 : 1,
            $sheet['balanced'] ? 'Assets equal liabilities plus equity.'
                : 'Out by ' . number_format(abs($sheet['difference']), 2) . '.', true);

        $items[] = self::item('unlinked_accounts', 'Cash or bank accounts not in the chart',
            (int) DB::table('accounts')->whereNull('ledger_account_id')->count(),
            'Their movements cannot reach the journal.', true);

        // An asset nobody said how to pay for is not in the books, so the balance sheet is short by its cost
        // and it cannot be depreciated. Those bought after this year ends are next year's concern.
        $items[] = self::item('unbooked_assets', 'Fixed assets not in the books',
            (int) DB::table('assets')
                ->where(fn ($q) => $q->whereNull('status')->orWhere('status', '!=', 'Deleted'))
                ->where('funded_by_capital', 0)->whereNull('account_id')
                ->where(fn ($q) => $q->whereNull('purchase_date')->orWhere('purchase_date', '<=', $to))
                ->count(),
            'Open each one and say how it was paid for.', true);

        $items[] = self::item('earlier_years', 'Earlier years still open',
            (int) FinancialYear::open()->where('end_date', '<', $from)->count(),
            'Years close oldest first.', true);

        // Worth knowing about, but not a reason to stop.
        $items[] = self::item('pending_expenses', 'Expenses still awaiting approval',
            (int) DB::table('expenses')->where('approval_status', 'Pending')
                ->whereBetween('date', [$from, $to])->count(),
            'They are not counted as cost until approved.', false);

        $items[] = self::item('negative_stock', 'Products showing negative stock',
            self::negativeStock(),
            'Usually a sale recorded before its purchase.', false);

        $items[] = self::item('pending_requests', 'Employee requests still waiting',
            self::pendingRequests(), 'They may turn into cost for this year.', false);

        $items[] = self::item('stock_mismatch', 'Stock value against the Inventory account',
            abs(InventoryValue::total($to) - InventoryValue::ledgerBalance($to)) < 0.005 ? 0 : 1,
            'Stock ' . number_format(InventoryValue::total($to), 2)
                . ' against ' . number_format(InventoryValue::ledgerBalance($to), 2) . '.', false);

        return $items;
    }

    public static function blockers(FinancialYear $year): array
    {
        return array_values(array_filter(self::checklist($year),
            fn ($item) => $item['blocking'] && $item['count'] > 0));
    }

    /** What the closing entry would say. */
    public static function preview(FinancialYear $year): array
    {
        $from = $year->start_date->format('Y-m-d');
        $to   = $year->end_date->format('Y-m-d');

        $rows = DB::table('journal_lines')
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->join('ledger_accounts', 'ledger_accounts.id', '=', 'journal_lines.ledger_account_id')
            ->whereIn('ledger_accounts.type', ['Income', 'Expense'])
            ->whereBetween('journal_entries.date', [$from, $to])
            // The closing entry itself must never be closed again.
            ->where('journal_entries.source_type', '!=', self::SOURCE)
            ->groupBy('journal_lines.ledger_account_id', 'ledger_accounts.code', 'ledger_accounts.name', 'ledger_accounts.type')
            ->selectRaw('journal_lines.ledger_account_id AS account, ledger_accounts.code, ledger_accounts.name,
                ledger_accounts.type, COALESCE(SUM(journal_lines.debit - journal_lines.credit), 0) AS net')
            ->orderBy('ledger_accounts.code')
            ->get();

        $lines  = [];
        $profit = 0.0;

        foreach ($rows as $row) {
            $net = round((float) $row->net, 2);

            if (abs($net) < Journal::TOLERANCE) {
                continue;
            }

            // Emptying an account means posting the opposite of what it holds.
            $lines[] = [
                'account' => (int) $row->account,
                'code'    => $row->code,
                'name'    => $row->name,
                'debit'   => $net < 0 ? -$net : 0,
                'credit'  => $net > 0 ? $net : 0,
                'note'    => 'Closed to retained earnings',
            ];

            // Income is a credit balance, expense a debit; profit is the net.
            $profit -= $net;
        }

        $profit = round($profit, 2);

        if ($lines) {
            $lines[] = [
                'account' => Journal::accountId(ChartOfAccounts::RETAINED_EARNINGS),
                'code'    => ChartOfAccounts::RETAINED_EARNINGS,
                'name'    => 'Retained Earnings',
                'debit'   => $profit < 0 ? -$profit : 0,
                'credit'  => $profit > 0 ? $profit : 0,
                'note'    => ($profit >= 0 ? 'Profit' : 'Loss') . ' for ' . $year->name,
            ];
        }

        return ['lines' => $lines, 'profit' => $profit, 'accounts' => count($lines) - ($lines ? 1 : 0)];
    }

    /** Close the year: post the entry, then lock it. */
    public static function close(FinancialYear $year, bool $force = false): JournalEntry
    {
        if ($year->isClosed()) {
            throw ValidationException::withMessages(['year' => $year->name . ' is already closed.']);
        }

        // Never bypassed, not even by the super admin's force: a later year's closing entry
        // moves profit into retained earnings on top of a balance an earlier open year can still change.
        $earlier = FinancialYear::open()
            ->where('end_date', '<', $year->start_date->format('Y-m-d'))
            ->orderBy('start_date')
            ->first();
        if ($earlier) {
            throw ValidationException::withMessages([
                'year' => $earlier->name . ' is still open. Years close oldest first.',
            ]);
        }

        if (!$force && $blockers = self::blockers($year)) {
            throw ValidationException::withMessages([
                'year' => 'Put these right first: '
                    . implode('; ', array_map(fn ($b) => $b['label'] . ' (' . $b['count'] . ')', $blockers)),
            ]);
        }

        $preview = self::preview($year);

        if (!$preview['lines']) {
            throw ValidationException::withMessages([
                'year' => 'There is no income or expense in ' . $year->name . ', so there is nothing to close.',
            ]);
        }

        return DB::transaction(function () use ($year, $preview) {
            $entry = Journal::post(self::SOURCE, $year->id, [
                'date'      => $year->end_date->format('Y-m-d'),
                'narration' => 'Closing ' . $year->name . ' — '
                    . ($preview['profit'] >= 0 ? 'profit ' : 'loss ')
                    . number_format(abs($preview['profit']), 2) . ' to retained earnings',
                'lines'     => $preview['lines'],
            ]);

            $year->forceFill([
                'status'    => FinancialYear::CLOSED,
                'closed_at' => now(),
                'closed_by' => auth('admin')->id(),
            ])->save();

            return $entry;
        });
    }

    /**
     * Why this admin may not reopen a year, or null if they may.
     *
     * Reopening undoes a year somebody has probably already reported on, so it is the
     * super admin's alone. Both screens that can reopen a year ask this, so there is one rule.
     */
    public static function reopenRefusal(): ?string
    {
        return auth('admin')->id() === 1 ? null : 'Only the super admin can reopen a closed year.';
    }

    /**
     * Reopen a closed year.
     *
     * The closing entry is **removed**, not reversed: it was a mechanical
     * summary of the year, not a transaction that happened, and leaving it
     * behind would mean a second close counted the same profit twice.
     */
    public static function reopen(FinancialYear $year): void
    {
        if (!$year->isClosed()) {
            throw ValidationException::withMessages(['year' => $year->name . ' is already open.']);
        }

        DB::transaction(function () use ($year) {
            // Reopen first: the lock would refuse to delete an entry inside a
            // closed year, and it is this very year being unlocked.
            $year->forceFill([
                'status'    => FinancialYear::OPEN,
                'closed_at' => null,
                'closed_by' => null,
                'edit_id'   => auth('admin')->id(),
                'edit_at'   => now(),
            ])->save();

            Journal::discard(self::SOURCE, $year->id);
        });
    }

    public static function closingEntry(FinancialYear $year): ?JournalEntry
    {
        return Journal::liveFor(self::SOURCE, $year->id);
    }

    /** Everything the closing statement prints. */
    public static function statement(FinancialYear $year): array
    {
        $from = $year->start_date->format('Y-m-d');
        $to   = $year->end_date->format('Y-m-d');

        return [
            'year'    => $year,
            'income'  => FinancialStatements::incomeStatement($from, $to, true),
            'sheet'   => FinancialStatements::balanceSheet($to),
            'trial'   => TrialBalance::build($from, $to, ['leaves' => true]),
            'closing' => self::closingEntry($year),
            'preview' => self::preview($year),
        ];
    }

    private static function item(string $key, string $label, int $count, string $detail, bool $blocking): array
    {
        return compact('key', 'label', 'count', 'detail', 'blocking');
    }

    private static function negativeStock(): int
    {
        $ids = DB::table('products')->where('status', 'Active')->pluck('id')->all();

        if (!$ids) {
            return 0;
        }

        return count(array_filter(\App\Models\Product\Product::stockMapFor($ids), fn ($qty) => $qty < 0));
    }

    /** Everything an employee has asked for and nobody has answered. */
    private static function pendingRequests(): int
    {
        $total = 0;

        foreach (array_keys(EmployeeRequests::TYPES) as $type) {
            $total += (int) EmployeeRequests::pending($type)->count();
        }

        return $total;
    }
}
