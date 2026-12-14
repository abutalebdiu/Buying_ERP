<?php

namespace App\Lib;

use App\Models\Account\JournalEntry;
use App\Models\Account\JournalLine;
use App\Models\Account\LedgerAccount;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/**
 * The double-entry journal — Step 3 of docs/accounting-plan.md.
 *
 * The only thing that writes `journal_entries`. One rule above all others:
 * **debits equal credits, or the entry is refused.** Nothing in the system is
 * allowed a way around that, which is what makes a trial balance possible.
 *
 * How an entry's life goes:
 *
 *   post()    writes it, or restates the live one for the same source when the
 *             row it came from changed and its year is still open;
 *   remove()  does not erase it — it posts the opposite entry and marks the
 *             original Reversed, so the history of a deleted payment survives
 *             (Step 0 Q5);
 *   reverse() the same thing, asked for by hand from the journal screen.
 *
 * A line names its account by **code** (`ChartOfAccounts::RECEIVABLE`) or by id.
 * Codes are the stable name; ids differ between installations.
 */
class Journal
{
    /** Anything smaller than this is rounding, not an imbalance. */
    public const TOLERANCE = 0.005;

    private static ?bool $installed = null;
    private static array $codes = [];
    private static bool $muted = false;

    public static function installed(): bool
    {
        return self::$installed ??= Schema::hasTable('journal_entries') && Schema::hasTable('journal_lines');
    }

    public static function forget(): void
    {
        self::$installed = null;
        self::$codes     = [];
    }

    /**
     * Run something without posting anything.
     *
     * For the backfill in Step 4 and for tooling that rebuilds entries itself,
     * so the model hooks do not fight it.
     */
    public static function muted(callable $work)
    {
        $was = self::$muted;
        self::$muted = true;

        try {
            return $work();
        } finally {
            self::$muted = $was;
        }
    }

    public static function isMuted(): bool
    {
        return self::$muted;
    }

    // ------------------------------------------------------------------ writing

    /**
     * Write or restate the entry for one source row.
     *
     * @param  string  $source  what produced it, e.g. 'cash' or 'order.invoice'
     * @param  array   $spec    date, narration, lines, module, manual
     * @return JournalEntry|null  null when there was nothing to post
     */
    public static function post(string $source, ?int $id, array $spec): ?JournalEntry
    {
        if (!self::installed() || self::$muted) {
            return null;
        }

        $lines = self::clean($spec['lines'] ?? []);

        // Nothing left to say: whatever was posted for this source goes.
        if (!$lines) {
            self::discard($source, $id);

            return null;
        }

        // With no source row to key on — a hand-written entry — there is
        // nothing to restate, so each one stands on its own.
        $entry = ($id === null ? null : self::liveFor($source, $id)) ?: new JournalEntry();

        return self::write($entry, [
            'date'        => FinancialYears::normalise($spec['date'] ?? null),
            'narration'   => $spec['narration'] ?? null,
            'source_type' => $source,
            'source_id'   => $id,
            'module_id'   => $spec['module'] ?? null,
            'is_manual'   => (bool) ($spec['manual'] ?? false),
            'status'      => JournalEntry::POSTED,
        ] + self::branch($spec), $lines);
    }

    /**
     * Would posting this change the books?
     *
     * Lets a caller find out *before* it writes the row, so a refusal can stop
     * the write instead of arriving after it. Saving a document re-posts its
     * entry whether or not anything financial moved, and only a real change
     * counts as posting into a period.
     */
    public static function wouldChange(string $source, ?int $id, array $spec): bool
    {
        if (!self::installed()) {
            return false;
        }

        $lines = self::clean($spec['lines'] ?? []);
        $entry = $id === null ? null : self::liveFor($source, $id);

        if (!$entry) {
            return (bool) $lines;
        }

        if (!$lines) {
            return true;
        }

        return !self::unchanged($entry, FinancialYears::normalise($spec['date'] ?? null), $lines, self::branch($spec));
    }

    /**
     * The branch an entry belongs to (design 7.14), only when the caller names one, so older callers
     * neither set nor clear it.
     */
    private static function branch(array $spec): array
    {
        return array_key_exists('branch', $spec) ? ['branch_id' => $spec['branch'] ? (int) $spec['branch'] : null] : [];
    }

    /** The live entry for a source row, if it has one. */
    public static function liveFor(string $source, ?int $id): ?JournalEntry
    {
        if (!self::installed()) {
            return null;
        }

        return JournalEntry::posted()->where('source_type', $source)
            ->where('source_id', $id)->orderByDesc('id')->first();
    }

    /**
     * The source row is gone. Post the opposite entry rather than erase this
     * one, so what happened stays on the books.
     */
    public static function remove(string $source, ?int $id, ?string $why = null): ?JournalEntry
    {
        if (!self::installed() || self::$muted) {
            return null;
        }

        $entry = self::liveFor($source, $id);

        return $entry ? self::reverse($entry, null, $why ?: 'The record it came from was deleted.') : null;
    }

    /**
     * Cancel an entry with its mirror image.
     *
     * The reversal takes the original's date, so the period it belonged to nets
     * back to nothing. Step 2 already refuses to touch a closed year, so that
     * date is always in an open one.
     */
    public static function reverse(JournalEntry $entry, ?string $date = null, ?string $why = null): JournalEntry
    {
        if ($entry->status === JournalEntry::REVERSAL) {
            throw ValidationException::withMessages(['entry' => 'A reversal cannot itself be reversed.']);
        }

        if ($entry->isReversed()) {
            throw ValidationException::withMessages(['entry' => "{$entry->entry_no} has already been reversed."]);
        }

        $lines = $entry->lines->map(fn ($line) => [
            'account'    => $line->ledger_account_id,
            'debit'      => (float) $line->credit,
            'credit'     => (float) $line->debit,
            'party_type' => $line->party_type,
            'party_id'   => $line->party_id,
            'note'       => $line->note,
            // A foreign-currency line reverses in its own currency too, so revaluation still adds up.
            'currency_id'   => $line->currency_id,
            'fc_debit'      => (float) $line->fc_credit,
            'fc_credit'     => (float) $line->fc_debit,
            'exchange_rate' => $line->exchange_rate,
            'order_id'      => $line->order_id,
            'cost_center_id' => $line->cost_center_id,
        ])->all();

        $reversal = self::write(new JournalEntry(), [
            'date'              => FinancialYears::normalise($date ?: $entry->date),
            'narration'         => 'Reversal of ' . $entry->entry_no . ($why ? ' — ' . $why : ''),
            'source_type'       => $entry->source_type,
            'source_id'         => $entry->source_id,
            'module_id'         => $entry->module_id,
            'is_manual'         => $entry->is_manual,
            'status'            => JournalEntry::REVERSAL,
            'reverses_entry_id' => $entry->id,
        ], self::clean($lines));

        $entry->forceFill(['status' => JournalEntry::REVERSED, 'edit_id' => auth('admin')->id(), 'edit_at' => now()])->save();

        return $reversal;
    }

    /** Erase an entry outright. Only for a source that never should have posted. */
    public static function discard(string $source, ?int $id): void
    {
        if (!self::installed()) {
            return;
        }

        foreach (JournalEntry::posted()->where('source_type', $source)->where('source_id', $id)->get() as $entry) {
            $entry->lines()->delete();
            $entry->delete();
        }
    }

    // ------------------------------------------------------------------ the one rule

    /**
     * @param  array  $lines  already cleaned
     */
    private static function write(JournalEntry $entry, array $attributes, array $lines): JournalEntry
    {
        // Saying the same thing again is not a posting.
        //
        // Documents are re-synced on every save, including ones that changed
        // nothing financial — a customer's phone number, a note on an order.
        // Without this, closing a year would make those rows uneditable
        // forever, because restating the entry would hit the closed-year lock.
        if ($entry->exists && self::unchanged($entry, $attributes['date'], $lines, array_intersect_key($attributes, ['branch_id' => 1]))) {
            return $entry;
        }

        $debit  = round(array_sum(array_column($lines, 'debit')), 2);
        $credit = round(array_sum(array_column($lines, 'credit')), 2);

        if (count($lines) < 2) {
            throw ValidationException::withMessages([
                'lines' => 'An entry needs at least two lines — something debited and something credited.',
            ]);
        }

        if (abs($debit - $credit) > self::TOLERANCE) {
            throw ValidationException::withMessages([
                'lines' => 'This entry does not balance: debits are ' . number_format($debit, 2)
                    . ' and credits are ' . number_format($credit, 2) . ', a difference of '
                    . number_format(abs($debit - $credit), 2) . '.',
            ]);
        }

        $year = FinancialYears::for($attributes['date']);
        FinancialYears::guard($attributes['date']);

        $entry->forceFill($attributes + [
            'financial_year_id' => $year?->id,
            'total'             => $debit,
        ] + ($entry->exists
            ? ['edit_id' => auth('admin')->id(), 'edit_at' => now()]
            : ['posted_by' => auth('admin')->id()]))->save();

        if (!$entry->entry_no) {
            $entry->entry_no = 'JV-' . str_pad((string) $entry->id, 6, '0', STR_PAD_LEFT);
            $entry->save();
        }

        // Restating replaces the lines wholesale, so the audit log keeps what
        // they said before.
        $replaced = $entry->lines()->get()
            ->map(fn ($l) => $l->only('ledger_account_id', 'debit', 'credit', 'party_type', 'party_id'))->all();

        if ($replaced) {
            Audit::record('restated', $entry, ['lines' => $replaced],
                ['lines' => array_map(fn ($l) => \Illuminate\Support\Arr::only($l,
                    ['account', 'debit', 'credit', 'party_type', 'party_id']), array_values($lines))]);
        }

        $entry->lines()->delete();

        foreach ($lines as $sort => $line) {
            JournalLine::create([
                'journal_entry_id'  => $entry->id,
                'ledger_account_id' => $line['account'],
                'debit'             => $line['debit'],
                'credit'            => $line['credit'],
                'party_type'        => $line['party_type'],
                'party_id'          => $line['party_id'],
                'note'              => $line['note'],
                'sort'              => $sort,
            ] + self::extras($line));
        }

        return $entry->load('lines');
    }

    /**
     * Does this entry already say exactly this?
     *
     * Only the accounting content counts — the date and the lines. A narration
     * is part of the record as it was posted, so re-wording it is not a reason
     * to rewrite a posted entry.
     */
    private static function unchanged(JournalEntry $entry, string $date, array $lines, array $branch = []): bool
    {
        if ($entry->date?->format('Y-m-d') !== $date) {
            return false;
        }

        if ($branch && (int) $entry->branch_id !== (int) $branch['branch_id']) {
            return false;
        }

        $existing = $entry->lines()->orderBy('sort')->orderBy('id')->get();

        if ($existing->count() !== count($lines)) {
            return false;
        }

        foreach ($lines as $i => $line) {
            $was = $existing[$i];

            if ((int) $was->ledger_account_id !== (int) $line['account']
                || abs((float) $was->debit - $line['debit']) > self::TOLERANCE
                || abs((float) $was->credit - $line['credit']) > self::TOLERANCE
                || (string) $was->party_type !== (string) $line['party_type']
                || (int) $was->party_id !== (int) $line['party_id']
                || (int) $was->currency_id !== (int) ($line['currency_id'] ?? 0)
                || abs((float) $was->fc_debit - (float) ($line['fc_debit'] ?? 0)) > self::TOLERANCE
                || abs((float) $was->fc_credit - (float) ($line['fc_credit'] ?? 0)) > self::TOLERANCE
                || (int) $was->order_id !== (int) ($line['order_id'] ?? 0)
                || (int) $was->cost_center_id !== (int) ($line['cost_center_id'] ?? 0)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Normalise the lines handed in: resolve account codes, drop the empty
     * ones, and refuse anything that cannot be posted to.
     */
    private static function clean(array $lines): array
    {
        $out = [];

        foreach ($lines as $line) {
            $debit  = round((float) ($line['debit'] ?? 0), 2);
            $credit = round((float) ($line['credit'] ?? 0), 2);

            // A line of nothing is not an error, it just has nothing to say.
            if (abs($debit) < self::TOLERANCE && abs($credit) < self::TOLERANCE) {
                continue;
            }

            // One side each. A negative debit is a credit, which is how a
            // reversal and a returned document arrive here.
            if ($debit < 0) {
                $credit -= $debit;
                $debit = 0.0;
            }

            if ($credit < 0) {
                $debit -= $credit;
                $credit = 0.0;
            }

            if ($debit > 0 && $credit > 0) {
                throw ValidationException::withMessages([
                    'lines' => 'A line is either a debit or a credit, never both.',
                ]);
            }

            $account = self::accountId($line['account'] ?? null);

            if (!$account) {
                throw ValidationException::withMessages([
                    'lines' => 'No account in the chart matches "' . (string) ($line['account'] ?? '') . '".',
                ]);
            }

            $party = $line['party'] ?? null;

            $out[] = [
                'account'    => $account,
                'debit'      => round($debit, 2),
                'credit'     => round($credit, 2),
                'party_type' => $line['party_type'] ?? ($party[0] ?? null),
                'party_id'   => $line['party_id'] ?? ($party[1] ?? null),
                'note'       => $line['note'] ?? null,
            ] + self::extras($line);
        }

        return array_values($out);
    }

    /**
     * The optional parts of a line: its foreign currency (design 7.13, D06), the order and the cost centre.
     * Only what was given is written, so older callers post exactly as before. A line whose sides were swapped
     * above (a negative amount) swaps its foreign amounts the same way.
     */
    private static function extras(array $line): array
    {
        $out = [];
        if (! empty($line['currency_id'])) {
            $fcDebit = round((float) ($line['fc_debit'] ?? 0), 4);
            $fcCredit = round((float) ($line['fc_credit'] ?? 0), 4);
            if ($fcDebit < 0 || $fcCredit < 0) {
                [$fcDebit, $fcCredit] = [abs($fcCredit), abs($fcDebit)];
            }
            $out += ['currency_id' => (int) $line['currency_id'], 'fc_debit' => $fcDebit, 'fc_credit' => $fcCredit,
                'exchange_rate' => (float) ($line['exchange_rate'] ?? 1) ?: 1];
        }
        foreach (['order_id', 'cost_center_id'] as $key) {
            if (! empty($line[$key])) {
                $out[$key] = (int) $line[$key];
            }
        }

        return $out;
    }

    /**
     * An account id from a code, an id or a model.
     *
     * Codes are numeric strings ('1120'), so is_numeric() cannot tell them from
     * ids. An **int** is an id; a **string** is a code, falling back to an id
     * only when no code matches it.
     *
     * A group account is refused: entries belong on the leaves, which is what
     * makes the chart's totals mean anything.
     */
    public static function accountId($account): ?int
    {
        if ($account instanceof LedgerAccount) {
            return $account->is_group ? self::refuseGroup($account) : $account->id;
        }

        if (is_int($account) || is_float($account)) {
            $row = LedgerAccount::find((int) $account);
        } else {
            $code = trim((string) $account);

            if ($code === '') {
                return null;
            }

            if (!array_key_exists($code, self::$codes)) {
                self::$codes[$code] = LedgerAccount::where('code', $code)->first()
                    ?: (ctype_digit($code) ? LedgerAccount::find((int) $code) : null);
            }

            $row = self::$codes[$code];
        }

        if (!$row) {
            return null;
        }

        return $row->is_group ? self::refuseGroup($row) : $row->id;
    }

    private static function refuseGroup(LedgerAccount $row): never
    {
        throw ValidationException::withMessages([
            'lines' => $row->code . ' ' . $row->name . ' is a group, and a group never takes entries.',
        ]);
    }

    /** Totals per account over a period — what the trial balance is built from. */
    public static function balances(?string $from = null, ?string $to = null): array
    {
        if (!self::installed()) {
            return [];
        }

        $rows = JournalLine::query()
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->when($from, fn ($q) => $q->where('journal_entries.date', '>=', $from))
            ->when($to, fn ($q) => $q->where('journal_entries.date', '<=', $to))
            ->groupBy('journal_lines.ledger_account_id')
            ->selectRaw('journal_lines.ledger_account_id AS account, SUM(journal_lines.debit) AS debit, SUM(journal_lines.credit) AS credit')
            ->get();

        $out = [];

        foreach ($rows as $row) {
            $out[(int) $row->account] = [
                'debit'  => round((float) $row->debit, 2),
                'credit' => round((float) $row->credit, 2),
                'net'    => round((float) $row->debit - (float) $row->credit, 2),
            ];
        }

        return $out;
    }
}
