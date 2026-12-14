<?php

namespace App\Traits;

use App\Models\Account\TransactionHistory;

/**
 * Keeps `transaction_histories` in step when a money row is edited or deleted.
 *
 * Why this exists: every controller that moves money writes a TransactionHistory
 * row on create, but almost none of them touch it again. Editing the amount left
 * the ledger showing the old figure, and deleting the row left an orphan
 * pointing at something that no longer exists. Account balances are unaffected
 * (they are summed from the source tables, not from here), but the transaction
 * history screen and the customer/supplier statements read this table, so they
 * were reporting transactions that had been changed or deleted.
 *
 * ⚠️ Matching has to use THREE columns. `module_id` is not unique — 2 is used by
 * Expense, OrderPayment and SupplierPayablePayment; 7 by Deposit and
 * ReturnCashAdvance; 20 by three different loan controllers. And
 * `module_invoice_id` is only the source row's id, so two modules can easily
 * both be (2, 5). Module + row id + invoice number together are unambiguous.
 */
trait SyncsLedger
{
    /**
     * Base query for the ledger rows belonging to one source record.
     */
    protected function ledgerQuery(int $moduleId, $moduleInvoiceId, ?string $invoiceNo)
    {
        $query = TransactionHistory::where('module_id', $moduleId)
            ->where('module_invoice_id', $moduleInvoiceId);

        if (! blank($invoiceNo)) {
            $query->where('invoice_no', $invoiceNo);
        }

        return $query;
    }

    /**
     * Update the ledger row(s) for a source record after its amount changed.
     *
     * Row by row through the model on purpose. A query-builder `update()` fires
     * no model events, which would walk straight past the closed-year lock
     * (`LocksClosedYears`) and leave the journal entry showing the old figure.
     *
     * @return int rows affected
     */
    protected function restateLedger(int $moduleId, $moduleInvoiceId, ?string $invoiceNo, array $attributes): int
    {
        $rows = $this->ledgerQuery($moduleId, $moduleInvoiceId, $invoiceNo)->get();

        foreach ($rows as $row) {
            $row->forceFill($attributes + [
                'edit_id' => auth('admin')->id(),
                'edit_at' => now(),
            ])->save();
        }

        return $rows->count();
    }

    /**
     * Remove the ledger row(s) for a source record that is being deleted.
     *
     * Through the model, for the same reason as restateLedger().
     *
     * @return int rows removed
     */
    protected function removeLedger(int $moduleId, $moduleInvoiceId, ?string $invoiceNo): int
    {
        $rows = $this->ledgerQuery($moduleId, $moduleInvoiceId, $invoiceNo)->get();

        foreach ($rows as $row) {
            $row->delete();
        }

        return $rows->count();
    }
}
