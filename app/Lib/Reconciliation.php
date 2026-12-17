<?php

namespace App\Lib;

use App\Models\Account\Account;
use App\Models\Account\BankReconciliation;
use App\Models\Account\TransactionHistory;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Agreeing an account with its bank statement — Step 5 of
 * docs/service-and-banking-plan.md.
 *
 * ## The sum being done
 *
 *     Books balance                    130,000
 *     Less: not yet on the statement    -9,500
 *     = Should match the statement     120,500
 *     Statement balance you typed      120,500
 *     Difference                             0   -> you may close it
 *
 * "Not yet on the statement" is a **signed** figure, and that sign is the whole
 * of the arithmetic. Money we have received but the bank has not shown yet is
 * in our books and not on the statement, so it comes off. A cheque we wrote
 * that nobody has presented is out of our books and not off the statement yet,
 * so it goes back on. Summing the unticked rows as `credit − debit` gives both
 * at once.
 *
 * ## What it reads
 *
 * The **cash book** (`transaction_histories`), not `Account::balance()` —
 * ticking off rows is the entire exercise, and those are the rows. The two
 * agree when the books are consistent, so the worksheet shows
 * `Account::balance()` beside its own figure: a difference there is a problem
 * with the books, not with the statement, and hiding it would be the wrong
 * kindness.
 *
 * Opening balance counts, and only for an Active account — the same rule
 * `Account::opendingbalance()` follows, because the statement includes it.
 */
class Reconciliation
{
    public const TOLERANCE = 0.01;

    /**
     * Everything the worksheet needs.
     *
     * @return array{
     *     rows: \Illuminate\Support\Collection, ticked: float, unticked: float,
     *     books: float, should_match: float, difference: float, can_close: bool,
     *     account_balance: float, drift: float, opening: float, movement: float
     * }
     */
    public static function worksheet(BankReconciliation $reconciliation): array
    {
        $account = $reconciliation->account;
        $date    = $reconciliation->statement_date->format('Y-m-d');

        // Rows that can belong to this statement: on this account, dated on or
        // before the statement date, and either free or already ticked here.
        // A row ticked on a different reconciliation is somebody else's.
        $rows = TransactionHistory::query()
            ->with(['moduletype:id,name', 'client:id,name,company_name'])
            ->where('account_id', $account->id)
            ->whereDate('date', '<=', $date)
            ->where(fn ($q) => $q->whereNull('reconciliation_id')
                ->orWhere('reconciliation_id', $reconciliation->id))
            ->orderBy('date')->orderBy('id')
            ->get();

        $signed = fn ($collection) => round((float) $collection->sum(
            fn ($row) => $row->cdf_type === 'debit' ? -(float) $row->amount : (float) $row->amount
        ), 2);

        $ticked   = $signed($rows->where('reconciliation_id', $reconciliation->id));
        $unticked = $signed($rows->whereNull('reconciliation_id'));

        $opening  = round((float) self::openingOf($account), 2);
        $movement = self::movementUpTo((int) $account->id, $date);
        $books    = round($opening + $movement, 2);

        // A closed reconciliation reports what it was agreed on, not what the
        // tables say today — that is the point of freezing it.
        if ($reconciliation->isClosed() && $reconciliation->books_balance !== null) {
            $books    = round((float) $reconciliation->books_balance, 2);
            $unticked = round((float) $reconciliation->unpresented, 2);
        }

        $shouldMatch = round($books - $unticked, 2);
        $difference  = round((float) $reconciliation->statement_balance - $shouldMatch, 2);
        $liveBalance = round((float) $account->balance($account->id), 2);

        return [
            'rows'            => $rows,
            'ticked'          => $ticked,
            'unticked'        => $unticked,
            'opening'         => $opening,
            'movement'        => $movement,
            'books'           => $books,
            'should_match'    => $shouldMatch,
            'difference'      => $difference,
            'can_close'       => abs($difference) < self::TOLERANCE,
            'account_balance' => $liveBalance,
            // The cash book against the payment tables, over the WHOLE life of
            // the account — not up to the statement date, which would compare a
            // period figure with a running one and report a difference for
            // every movement dated later. This figure should always be nothing;
            // when it is not, the books disagree with themselves and the
            // worksheet says so rather than hiding it.
            'drift'           => round($opening + self::movementUpTo((int) $account->id, '9999-12-31') - $liveBalance, 2),
        ];
    }

    /**
     * Refuse before the payment row is touched, not after.
     *
     * `LocksReconciled` guards the cash book row itself, but a payment's cash
     * row is written and removed from its `saved`/`deleted` hooks — by which
     * point the payment has already changed. Inside a controller's
     * `DB::transaction` the throw still rolls everything back, but a model
     * deleted on its own would be half-applied: the payment gone, the frozen
     * cash row still there.
     *
     * So every payment that can post cash asks this first, in `saving` and
     * `deleting`. Called with the module the payment posts under and its row id.
     */
    public static function assertRowsFree(int $moduleId, $rowId, string $verb = 'changed'): void
    {
        if (!$rowId || !BankReconciliation::closedIds()) {
            return;
        }

        $frozen = TransactionHistory::where('module_id', $moduleId)
            ->where('module_invoice_id', $rowId)
            ->whereIn('reconciliation_id', BankReconciliation::closedIds())
            ->first();

        if (!$frozen) {
            return;
        }

        $statement = BankReconciliation::find($frozen->reconciliation_id);

        throw ValidationException::withMessages([
            'reconciliation' => 'This payment was agreed with the bank statement of '
                . ($statement?->statement_date?->format('d M Y') ?? 'a closed reconciliation')
                . ', so it cannot be ' . $verb . '. Reopen that reconciliation first.',
        ]);
    }

    /** Opening balance, counted the way `Account::balance()` counts it. */
    public static function openingOf(Account $account): float
    {
        return $account->status === 'Active' ? (float) $account->opening_balance : 0.0;
    }

    /**
     * Net cash book movement on an account up to and including a date.
     *
     * The cash book also lists the account's opening balance as a row (Account::syncOpeningRow: module 1,
     * NoDebitCredit). `books` adds the opening balance itself, so that row is left out here; counted twice, the
     * books would be higher than the account's own balance by exactly the opening balance.
     */
    public static function movementUpTo(int $accountId, string $date): float
    {
        $row = TransactionHistory::query()
            ->where('account_id', $accountId)
            ->whereDate('date', '<=', $date)
            ->whereNot(fn ($q) => $q->where('module_id', 1)->where('cdf_type', 'NoDebitCredit'))
            ->selectRaw("COALESCE(SUM(CASE WHEN cdf_type = 'debit' THEN -amount ELSE amount END), 0) AS net")
            ->first();

        return round((float) $row->net, 2);
    }

    /**
     * Tick exactly these rows, and untick anything else on this reconciliation.
     *
     * @param  array<int>  $ids  cash book row ids the statement showed
     * @return array{0: int, 1: int} ticked, unticked
     */
    public static function tick(BankReconciliation $reconciliation, array $ids): array
    {
        self::assertOpen($reconciliation);

        $allowed = TransactionHistory::query()
            ->where('account_id', $reconciliation->account_id)
            ->whereDate('date', '<=', $reconciliation->statement_date->format('Y-m-d'))
            ->where(fn ($q) => $q->whereNull('reconciliation_id')
                ->orWhere('reconciliation_id', $reconciliation->id))
            ->pluck('id')->map(fn ($id) => (int) $id)->all();

        $wanted = array_values(array_intersect(array_map('intval', $ids), $allowed));
        $on = $off = 0;

        DB::transaction(function () use ($reconciliation, $allowed, $wanted, &$on, &$off) {
            foreach (TransactionHistory::whereIn('id', $allowed)->get() as $row) {
                $shouldBeOn = in_array((int) $row->id, $wanted, true);
                $isOn       = (int) $row->reconciliation_id === (int) $reconciliation->id;

                if ($shouldBeOn === $isOn) {
                    continue;
                }

                // Through the model, so the journal and the closed-year lock
                // both see it — exactly as everything else that writes here.
                $row->forceFill([
                    'reconciliation_id' => $shouldBeOn ? $reconciliation->id : null,
                    'reconciled_at'     => $shouldBeOn ? now() : null,
                ])->save();

                $shouldBeOn ? $on++ : $off++;
            }
        });

        return [$on, $off];
    }

    /**
     * Agree it and freeze it.
     *
     * The figures are stored as they stand, so a movement entered later and
     * dated earlier cannot change what was signed off — it will show up as a
     * difference on the NEXT statement, which is where it belongs.
     */
    public static function close(BankReconciliation $reconciliation, ?string $note = null): array
    {
        // Answered, not thrown: closing twice is a person pressing a button
        // again, not a program doing something it should not.
        if ($reconciliation->isClosed()) {
            return [false, 'That reconciliation was already agreed on '
                . $reconciliation->closed_at->format('d M Y') . '. Reopen it to change anything.'];
        }

        $sheet = self::worksheet($reconciliation);

        if (!$sheet['can_close']) {
            return [false, 'The difference is ' . number_format($sheet['difference'], 2)
                . '. Tick every entry the statement shows, or correct the statement balance, before closing.'];
        }

        $reconciliation->forceFill([
            'books_balance' => $sheet['books'],
            'unpresented'   => $sheet['unticked'],
            'closed_at'     => now(),
            'closed_by'     => auth('admin')->id(),
            'note'          => $note ?: $reconciliation->note,
        ])->save();

        BankReconciliation::forget();

        return [true, 'Reconciliation closed. Its entries are frozen.'];
    }

    /** Let it go again, and release its rows. Super admin only — the caller checks. */
    public static function reopen(BankReconciliation $reconciliation): array
    {
        if (!$reconciliation->isClosed()) {
            return [false, 'That reconciliation is already open.'];
        }

        if ($later = self::laterClosed($reconciliation)) {
            return [false, 'Reopen ' . $later->statement_date->format('d M Y')
                . ' first — a later statement has already been agreed on this account.'];
        }

        DB::transaction(function () use ($reconciliation) {
            // Un-ticking is a save on rows that are frozen at this instant, so
            // the guard is told this one is deliberate.
            BankReconciliation::$releasing = true;

            try {
                $reconciliation->forceFill([
                    'closed_at' => null, 'closed_by' => null,
                    'books_balance' => null, 'unpresented' => null,
                    'edit_id' => auth('admin')->id(), 'edit_at' => now(),
                ])->save();

                BankReconciliation::forget();
            } finally {
                BankReconciliation::$releasing = false;
            }
        });

        return [true, 'Reconciliation reopened. Its entries can be changed again.'];
    }

    /** Throw the row away, with its ticks. Only while it is open. */
    public static function discard(BankReconciliation $reconciliation): array
    {
        if ($reconciliation->isClosed()) {
            return [false, 'A closed reconciliation cannot be deleted. Reopen it first.'];
        }

        DB::transaction(function () use ($reconciliation) {
            self::tick($reconciliation, []);
            $reconciliation->delete();
        });

        return [true, 'Reconciliation deleted.'];
    }

    /**
     * What the dashboard and the account list want to know: when each account
     * was last agreed, and how long ago that was.
     *
     * @return array<int, array{date: ?string, closed: bool, days: ?int}>
     */
    public static function lastAgreed(): array
    {
        $out = [];

        foreach (BankReconciliation::query()->orderByDesc('statement_date')->get() as $row) {
            // The newest agreed statement wins over a newer half-finished one.
            $seen = $out[$row->account_id ?? ''] ?? null;

            if ($seen && ($seen['closed'] || !$row->isClosed())) {
                continue;
            }

            $out[(int) $row->account_id] = [
                'date'   => $row->statement_date?->format('Y-m-d'),
                'closed' => $row->isClosed(),
                // Whole days. `diffInDays()` returns a float in Carbon 3, and
                // the dashboard was printing "last agreed 153.47646357258 days
                // ago" — the statement date carries no time of day, so the
                // fraction is the time of the request and means nothing.
                'days'   => $row->statement_date ? (int) floor($row->statement_date->diffInDays(now())) : null,
            ];
        }

        return $out;
    }

    /** A reconciliation already agreed on the same account for a later date. */
    private static function laterClosed(BankReconciliation $reconciliation): ?BankReconciliation
    {
        return BankReconciliation::closed()
            ->where('account_id', $reconciliation->account_id)
            ->where('id', '!=', $reconciliation->id)
            ->whereDate('statement_date', '>', $reconciliation->statement_date->format('Y-m-d'))
            ->orderBy('statement_date')
            ->first();
    }

    private static function assertOpen(BankReconciliation $reconciliation): void
    {
        if ($reconciliation->isClosed()) {
            throw ValidationException::withMessages([
                'reconciliation' => 'That reconciliation is closed. Reopen it before changing anything.',
            ]);
        }
    }
}
