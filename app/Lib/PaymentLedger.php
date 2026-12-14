<?php

namespace App\Lib;

use App\Models\Account\Account;
use App\Models\Account\TransactionHistory;

/**
 * Keeps one ledger row and the account balances in step with a payment row.
 *
 * Call it after the payment has been saved or deleted: Account::balance() sums
 * the payment tables, so it already reflects the change.
 */
class PaymentLedger
{
    /**
     * @param  string  $direction  'credit' (money in) or 'debit' (money out)
     * @param  array   $row        date, account_id, payment_method_id, client_id, note, advance_amount
     * @param  bool   $byNumber   false when the row id alone identifies the ledger row within the module
     * @param  bool   $byDirection true when one row posts both a credit and a debit (account transfer)
     */
    public static function sync(int $moduleId, int $rowId, string $number, string $direction, float $amount, array $row, bool $byNumber = true, bool $byDirection = false): void
    {
        // Only a row that puts cash in the book is tied to a period. Taking one
        // away (amount 0) is refused by the ledger row's own guard instead, on
        // the date it was written with.
        if ($amount > 0 && !empty($row['date'])) {
            FinancialYears::guard($row['date']);
        }

        $ledger = TransactionHistory::where('module_id', $moduleId)
            ->where('module_invoice_id', $rowId)
            ->when($byNumber, fn ($q) => $q->where('invoice_no', $number))
            ->when($byDirection, fn ($q) => $q->where('cdf_type', $direction))
            ->first();

        $previousAccount = $ledger?->account_id;

        if ($amount <= 0 || empty($row['account_id'])) {
            $ledger?->delete();
            self::syncAccounts([$previousAccount]);

            return;
        }

        $account = Account::findOrFail($row['account_id']);
        $balance = (float) $account->balance($account->id);
        $signed  = $direction === 'credit' ? $amount : -$amount;
        $isNew   = !$ledger;

        $ledger ??= new TransactionHistory([
            'module_id'         => $moduleId,
            'module_invoice_id' => $rowId,
            'invoice_no'        => $number,
        ]);

        // A row that stays on its account keeps the opening figure it was written with.
        $before = !$isNew && (int) $previousAccount === (int) $account->id
            ? (float) $ledger->pre_balance
            : round($balance - $signed, 2);

        $ledger->forceFill([
            'invoice_no'        => $number,
            'date'              => $row['date'],
            'year'              => date('Y', strtotime($row['date'])),
            'amount'            => $amount,
            'main_amount'       => $amount,
            'advance_amount'    => $row['advance_amount'] ?? 0,
            'cdf_type'          => $direction,
            'account_id'        => $account->id,
            'payment_method_id' => $row['payment_method_id'] ?? null,
            'client_id'         => $row['client_id'],
            'note'              => $row['note'] ?? null,
            'pre_balance'       => $before,
            'per_balance'       => round($before + $signed, 2),
        ] + ($isNew ? ['entry_id' => auth('admin')->id(), 'status' => 'Settled'] : ['edit_id' => auth('admin')->id(), 'edit_at' => now()]))->save();

        if ($isNew) {
            $ledger->txt_no = 'TNH000' . $ledger->id;
            $ledger->save();
        }

        self::syncAccounts([$previousAccount, $account->id]);
    }

    public static function syncAccounts(array $ids): void
    {
        foreach (Account::whereIn('id', array_unique(array_filter($ids)))->get() as $account) {
            $account->main_balance = $account->balance($account->id);
            $account->save();
        }
    }
}
