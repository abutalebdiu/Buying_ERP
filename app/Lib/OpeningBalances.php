<?php

namespace App\Lib;

use App\Models\Account\JournalEntry;
use App\Models\Account\LedgerAccount;
use Illuminate\Validation\ValidationException;

/**
 * The entry the books start from — Step 4 of docs/accounting-plan.md.
 *
 * Everything the business was carrying on the day the books opened: cash in
 * the bank, stock on the shelf, anything else with an opening balance in the
 * chart. The other side is the owner's capital, because whatever the business
 * held on day one was put there by whoever owns it.
 *
 * What customers owed and what was owed to suppliers is **not** here — each of
 * those is its own entry, posted by `DocumentJournal::partyOpening()` from the
 * party's own opening figure, so the balance can be read per customer. Adding
 * them here as well would count the same money twice.
 *
 * One entry, keyed on a fixed id, so running the backfill again restates it
 * instead of adding a second one.
 */
class OpeningBalances
{
    public const SOURCE = 'opening.balances';
    public const ID     = 1;

    /** The day everything starts. */
    public static function date(): string
    {
        return FinancialYears::openingDate() ?: date('Y') . '-01-01';
    }

    /**
     * The opening entry, as lines.
     *
     * Capital is whatever makes the two sides agree, which is exactly what an
     * opening balance sheet says: assets less liabilities is what the owner
     * has in it.
     *
     * @return array{lines: array, capital: float, accounts: int}
     */
    public static function build(): array
    {
        $lines   = [];
        $balance = 0.0;
        $counted = 0;

        $accounts = LedgerAccount::with('accounts:id,ledger_account_id,opening_balance,status')
            ->where('is_group', false)
            ->where('code', '!=', ChartOfAccounts::CAPITAL)
            ->orderBy('code')->get();

        foreach ($accounts as $account) {
            $opening = $account->openingBalance();

            if (abs($opening) < Journal::TOLERANCE) {
                continue;
            }

            $debit = $account->debitNormal();

            $lines[] = [
                'account' => $account->id,
                'debit'   => $debit ? $opening : 0,
                'credit'  => $debit ? 0 : $opening,
                'note'    => 'Opening balance',
            ];

            $balance += $debit ? $opening : -$opening;
            $counted++;
        }

        // Stock the business already had. It is counted from the products
        // themselves rather than typed into the chart, because that is where
        // the opening quantity lives — and without it the balance sheet would
        // open with no inventory at all. A figure entered on 1140 by hand wins,
        // since somebody meant it.
        $inventory = LedgerAccount::where('code', ChartOfAccounts::INVENTORY)->first();

        if ($inventory && abs($inventory->openingBalance()) < Journal::TOLERANCE) {
            $stock = InventoryValue::openingStockValue();

            if ($stock > Journal::TOLERANCE) {
                $lines[] = [
                    'account' => $inventory->id,
                    'debit'   => $stock,
                    'credit'  => 0,
                    'note'    => 'Opening stock, at its purchase price',
                ];

                $balance += $stock;
                $counted++;
            }
        }

        $capital = round($balance, 2);

        if ($lines) {
            // A positive balance means the assets outweigh the liabilities, so
            // the owner has that much in the business: a credit to capital.
            $lines[] = [
                'account' => ChartOfAccounts::CAPITAL,
                'debit'   => $capital < 0 ? -$capital : 0,
                'credit'  => $capital > 0 ? $capital : 0,
                'note'    => 'Opening capital — assets less liabilities brought in',
            ];
        }

        return ['lines' => $lines, 'capital' => $capital, 'accounts' => $counted];
    }

    /**
     * Post it, and record the same capital figure on the chart so the two
     * views of the opening balances cannot disagree.
     */
    public static function post(): ?JournalEntry
    {
        $built = self::build();

        if (!$built['lines']) {
            Journal::discard(self::SOURCE, self::ID);

            return null;
        }

        $entry = Journal::post(self::SOURCE, self::ID, [
            'date'      => self::date(),
            'narration' => 'Opening balances as at ' . date('d M Y', strtotime(self::date())),
            'lines'     => $built['lines'],
        ]);

        $capital = LedgerAccount::where('code', ChartOfAccounts::CAPITAL)->first();

        if ($capital && abs((float) $capital->opening_balance - abs($built['capital'])) > Journal::TOLERANCE) {
            $capital->forceFill([
                'opening_balance' => round(abs($built['capital']), 2),
                'opening_date'    => self::date(),
            ])->save();
        }

        return $entry;
    }

    /**
     * Bring the opening entry up to date after something it is built from changed: an account's opening balance, its
     * status, or the place it is filed under in the chart. `Account` calls this from its own save and delete, so no
     * screen has to remember to (ACC-05 of docs/audit-2026-12-02.md — it used to be restated only by
     * `accounting:backfill`, so the books' cash drifted from `Account::balance()` the moment an account was added or
     * edited). Does nothing while the journal is muted or not installed.
     */
    public static function restate(): ?JournalEntry
    {
        if (!Journal::installed() || Journal::isMuted()) {
            return null;
        }

        return self::post();
    }

    /**
     * Refuse a change to what the opening entry says once the period the books opened in is closed.
     *
     * The entry is dated the day the books opened, so restating it moves figures in that year. A closed year
     * is not to be changed behind its back, and the way to put money into an account later is a deposit or an
     * account transfer, which are dated today.
     */
    public static function assertEditable(string $field = 'opening_balance'): void
    {
        if (!Journal::installed() || Journal::isMuted()) {
            return;
        }

        if ($problem = FinancialYears::problemWith(self::date())) {
            throw ValidationException::withMessages([$field => 'An opening balance belongs to the day the books opened ('
                . date('d M Y', strtotime(self::date())) . '), and that period cannot be changed: ' . $problem
                . ' To put money into an account now, record a deposit or an account transfer.']);
        }
    }

    public static function entry(): ?JournalEntry
    {
        return Journal::liveFor(self::SOURCE, self::ID);
    }
}
