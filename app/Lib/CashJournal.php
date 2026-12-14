<?php

namespace App\Lib;

use App\Models\Account\Account;
use App\Models\Account\AccountTransfer;
use App\Models\Account\ModuleType;
use App\Models\Account\TransactionHistory;
use App\Models\Account\LedgerAccount;
use Illuminate\Validation\ValidationException;

/**
 * Every row of the cash book, as a journal entry — Step 3 of
 * docs/accounting-plan.md.
 *
 * `transaction_histories` is already a complete record of every movement
 * through an account, written by one function and stamped with the module that
 * caused it. So one side of the entry is known for nothing: the account the
 * money went into or out of. This class supplies the other side.
 *
 * Because the hook sits on the `TransactionHistory` model itself, the journal's
 * cash can never drift from the cash book — one row, one entry, by
 * construction. `docs/tools/verify_journal.php` checks exactly that.
 */
class CashJournal
{
    /**
     * module id => the account on the other side of the cash.
     *
     * Read it as: money came IN to the account, so what gave it up; or money
     * went OUT, so what received it.
     */
    public const CONTRA = [
        // 1 Opening Balance — the chart carries the openings; see SKIP.
        2  => ChartOfAccounts::RECEIVABLE,         // customer pays a sales order
        3  => ChartOfAccounts::PAYABLE,            // we pay a supplier
        4  => ChartOfAccounts::PAYABLE,            // supplier refunds a purchase return
        5  => ChartOfAccounts::EXPENSE_PAYABLE,    // an approved expense is paid
        6  => ChartOfAccounts::SALARY_PAYABLE,     // salary paid
        7  => ChartOfAccounts::CAPITAL,            // money put into the business
        8  => ChartOfAccounts::DRAWINGS,           // money taken out of it
        // 9 Account Transfer — the other account; see contraFor().
        10 => ChartOfAccounts::RECEIVABLE,         // we refund a sales return
        11 => ChartOfAccounts::SERVICE_RECEIVABLE, // a service bill is paid
        12 => ChartOfAccounts::EMPLOYEE_ADVANCE,   // salary advance handed over
        13 => ChartOfAccounts::EMPLOYEE_ADVANCE,   // employee loan handed over
        14 => ChartOfAccounts::SALARY_PAYABLE,     // salary (legacy module)
        15 => ChartOfAccounts::CUSTOMER_ADVANCE,   // customer pays in advance
        16 => ChartOfAccounts::SUPPLIER_ADVANCE,   // we pay a supplier in advance
        17 => ChartOfAccounts::RECEIVABLE,         // customer settles an old due
        18 => ChartOfAccounts::PAYABLE,            // we settle an old supplier due
        19 => ChartOfAccounts::SALARY_PAYABLE,     // conveyance allowance paid
        20 => ChartOfAccounts::STAFF_CASH_ADVANCE, // cash float given to staff
        21 => ChartOfAccounts::STAFF_CASH_ADVANCE, // that float comes back
        22 => ChartOfAccounts::OFFICIAL_LOAN,      // we borrow
        23 => ChartOfAccounts::CUSTOMER_LOAN,      // we borrow from a customer
        24 => ChartOfAccounts::CUSTOMER_LOAN,      // we repay them
        25 => ChartOfAccounts::OFFICIAL_LOAN,      // we repay a loan
        26 => ChartOfAccounts::SALARY_PAYABLE,     // festival bonus paid
        27 => ChartOfAccounts::PF_PAYABLE,         // provident fund paid out
        28 => ChartOfAccounts::SALARY_PAYABLE,     // overtime paid
        29 => ChartOfAccounts::EMPLOYEE_ADVANCE,   // employee repays a loan
        30 => ChartOfAccounts::RECEIVABLE,         // customer withheld our VAT
        31 => ChartOfAccounts::RECEIVABLE,         // customer withheld our AIT
        32 => ChartOfAccounts::PAYABLE,            // we withheld a supplier's VAT
        33 => ChartOfAccounts::PAYABLE,            // we withheld a supplier's AIT
        34 => ChartOfAccounts::RECEIVABLE,         // customer settlement, either way
        35 => ChartOfAccounts::PAYABLE,            // supplier settlement, either way
        36 => ChartOfAccounts::SERVICE_RECEIVABLE, // customer withheld VAT on a service bill
        37 => ChartOfAccounts::SERVICE_RECEIVABLE, // and AIT on one
        38 => ChartOfAccounts::FIXED_ASSETS,       // we pay for a fixed asset (the asset's own class: see contraFor)
        39 => ChartOfAccounts::FIXED_ASSETS,       // money received for one we sold (likewise)
    ];

    /**
     * Rows that post nothing.
     *
     * 1 — an opening balance is already in the chart as the account's opening,
     *     and Step 4 posts the one opening entry. Posting it here as well would
     *     count the same money twice.
     */
    public const SKIP = [1];

    /**
     * Modules where the account's own side is the OPPOSITE of what `cdf_type`
     * suggests.
     *
     * Tax withheld from a supplier lands in a holding account that is a
     * liability: we now owe the government. The cash book calls that "in"
     * because the holding account's balance grew, but a liability growing is a
     * credit, not a debit.
     */
    public const LIABILITY_HOLDING = [32, 33];

    /** Who a module's `client_id` refers to. */
    public const PARTY = [
        2  => 'customer', 10 => 'customer', 11 => 'customer', 15 => 'customer',
        17 => 'customer', 23 => 'customer', 24 => 'customer', 30 => 'customer',
        31 => 'customer', 34 => 'customer', 36 => 'customer', 37 => 'customer',
        3  => 'supplier', 4  => 'supplier', 16 => 'supplier', 18 => 'supplier',
        32 => 'supplier', 33 => 'supplier', 35 => 'supplier',
        6  => 'employee', 12 => 'employee', 13 => 'employee', 14 => 'employee',
        19 => 'employee', 20 => 'employee', 21 => 'employee', 26 => 'employee',
        27 => 'employee', 28 => 'employee', 29 => 'employee',
    ];

    /** Where a cash book row's journal entry is filed. */
    public const SOURCE = 'cash';

    /** Post, restate or withdraw the entry for one cash book row. */
    public static function post(TransactionHistory $row): void
    {
        $lines = self::linesFor($row);

        if (!$lines) {
            Journal::discard(self::SOURCE, $row->id);

            return;
        }

        Journal::post(self::SOURCE, $row->id, [
            'date'      => $row->date,
            'module'    => (int) $row->module_id,
            'narration' => self::narration($row),
            'lines'     => $lines,
        ]);
    }

    public static function remove(TransactionHistory $row): void
    {
        Journal::remove(self::SOURCE, $row->id, 'The cash book row was deleted.');
    }

    /**
     * The two lines for one cash book row, or none when it posts nothing.
     */
    public static function linesFor(TransactionHistory $row): array
    {
        $module = (int) $row->module_id;
        $amount = round((float) $row->amount, 2);

        if ($amount <= 0 || in_array($module, self::SKIP, true)) {
            return [];
        }

        // 'NoDebitCredit' is how the opening rows are marked: a note, not a movement.
        if (!in_array($row->cdf_type, ['credit', 'debit'], true)) {
            return [];
        }

        // Both sides of a transfer are written as separate rows. One entry is
        // enough to say the money moved, so only the receiving row posts.
        if ($module === 9 && $row->cdf_type !== 'credit') {
            return [];
        }

        $cash = self::ledgerFor($row->account_id);

        if (!$cash) {
            // An account outside the chart is a setup problem, not an entry to
            // guess at. The chart screen already shouts about it.
            return [];
        }

        $contra = self::contraFor($row);

        if (!$contra) {
            return [];
        }

        // Money in debits the account it arrived in — unless the account is a
        // liability holding one, where the balance growing means a credit.
        $accountIsDebit = $row->cdf_type === 'credit';

        if (in_array($module, self::LIABILITY_HOLDING, true)) {
            $accountIsDebit = !$accountIsDebit;
        }

        $party = self::partyFor($row);

        $cashLine = [
            'account' => $cash,
            'debit'   => $accountIsDebit ? $amount : 0,
            'credit'  => $accountIsDebit ? 0 : $amount,
            'note'    => $row->txt_no,
        ];

        $contraLine = [
            'account'    => $contra,
            'debit'      => $accountIsDebit ? 0 : $amount,
            'credit'     => $accountIsDebit ? $amount : 0,
            'party_type' => $party[0],
            'party_id'   => $party[1],
            'note'       => $row->invoice_no ?: null,
        ];

        return $accountIsDebit ? [$cashLine, $contraLine] : [$contraLine, $cashLine];
    }

    /**
     * The account on the other side.
     *
     * Everything comes from the CONTRA table except a transfer, whose other
     * side is another real account rather than a category.
     */
    private static function contraFor(TransactionHistory $row)
    {
        $module = (int) $row->module_id;

        if ($module === 9) {
            $transfer = AccountTransfer::find($row->module_invoice_id);

            return $transfer ? self::ledgerFor($transfer->from_account_id) : null;
        }

        // An asset sits under the class it was filed under (Equipment, Vehicle...), not one fixed account.
        if (in_array($module, [38, 39], true)) {
            $asset = \App\Models\Report\Asset::find($row->module_invoice_id);

            return $asset ? $asset->ledgerAccountId() : null;
        }

        return self::CONTRA[$module] ?? null;
    }

    /** @return array{0: ?string, 1: ?int} */
    private static function partyFor(TransactionHistory $row): array
    {
        $type = self::PARTY[(int) $row->module_id] ?? null;

        return $type && $row->client_id ? [$type, (int) $row->client_id] : [null, null];
    }

    private static function narration(TransactionHistory $row): string
    {
        $module = ModuleType::find($row->module_id)?->name ?: 'Cash movement';
        $parts  = array_filter([$module, $row->invoice_no, $row->note]);

        return mb_substr(implode(' — ', $parts), 0, 255);
    }

    /** The chart account a cash, bank or tax holding account is filed under. */
    public static function ledgerFor($accountId): ?int
    {
        if (!$accountId) {
            return null;
        }

        $ledger = Account::where('id', $accountId)->value('ledger_account_id');

        if (!$ledger) {
            return null;
        }

        // A leaf only. A bank account filed under a group would make the whole
        // group untotallable.
        return LedgerAccount::where('id', $ledger)->where('is_group', false)->value('id');
    }

    /**
     * Cash book rows whose entry is missing, wrong or unbalanced.
     *
     * Used by the verify script and by the journal screen's health line, so a
     * drift is noticed rather than discovered in a report months later.
     */
    public static function unposted(): array
    {
        $out = [];

        TransactionHistory::whereNull('deleted_at')->orderBy('id')
            ->chunk(500, function ($rows) use (&$out) {
                foreach ($rows as $row) {
                    $lines = self::linesFor($row);
                    $entry = Journal::liveFor(self::SOURCE, $row->id);

                    if (!$lines) {
                        if ($entry) {
                            $out[] = [$row->id, (int) $row->module_id, 'posted but should not be'];
                        }

                        continue;
                    }

                    if (!$entry) {
                        $out[] = [$row->id, (int) $row->module_id, 'no journal entry'];

                        continue;
                    }

                    $expected = round(array_sum(array_column($lines, 'debit')), 2);

                    if (abs($expected - (float) $entry->total) > Journal::TOLERANCE) {
                        $out[] = [$row->id, (int) $row->module_id, 'entry says ' . $entry->total . ', row says ' . $expected];
                    }
                }
            });

        return $out;
    }

    /** Modules in the cash book that this class has no account for. */
    public static function unmappedModules(): array
    {
        $known = array_merge(array_keys(self::CONTRA), self::SKIP, [9]);

        return TransactionHistory::whereNull('deleted_at')
            ->whereNotIn('module_id', $known)
            ->distinct()->pluck('module_id')->all();
    }

    /** Refuse quietly guessing at a module nobody mapped. */
    public static function assertMapped(int $module): void
    {
        if (!isset(self::CONTRA[$module]) && $module !== 9 && !in_array($module, self::SKIP, true)) {
            throw ValidationException::withMessages([
                'module' => "Cash module {$module} has no account in App\\Lib\\CashJournal::CONTRA, so it cannot be journalised.",
            ]);
        }
    }
}
