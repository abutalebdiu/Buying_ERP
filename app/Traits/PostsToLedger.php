<?php

namespace App\Traits;

use App\Lib\FinancialYears;
use App\Lib\PaymentLedger;

/**
 * A row that moves money through an account.
 *
 * Saving or deleting it writes, restates or removes its ledger row and brings
 * the account balances up to date, so no controller can forget to. Money cannot
 * leave an account that does not hold it, and no money moves in or out of a
 * closed financial year.
 *
 * The model describes itself in ledgerSpec():
 *   module, direction ('credit' | 'debit'), amount (0 = nothing to post),
 *   number, date, client, note
 *
 * Query-builder updates and deletes bypass this — go through the model.
 */
trait PostsToLedger
{
    use GuardsAccountBalance;

    /** @return array{0: ?int, 1: float} */
    public function outgoing(): array
    {
        $spec = $this->ledgerSpec();

        return [$this->account_id, $spec['direction'] === 'debit' ? (float) $spec['amount'] : 0.0];
    }

    public static function bootPostsToLedger(): void
    {
        // No cash may be added to, changed in or taken out of a closed year.
        //
        // Only rows that actually move money through an account are locked. A
        // row that posts nothing — a provident fund opening balance carried in
        // from before this system, an unpaid allowance — writes no cash book
        // row, so there is nothing here to protect. From Step 3 its journal
        // entry is locked instead, by LocksClosedYears on the entry itself.
        static::saving(fn ($row) => $row->assertYearAcceptsCash());
        static::deleting(fn ($row) => $row->assertYearAcceptsCash());

        // Nor may a payment already agreed with a bank statement move. Asked
        // here, BEFORE the row changes: the cash book row's own guard fires
        // from postToLedger(), which runs after the payment has been written.
        static::saving(fn ($row) => $row->assertNotReconciled('changed'));
        static::deleting(fn ($row) => $row->assertNotReconciled('deleted'));

        static::saved(fn ($row) => $row->postToLedger());

        static::deleted(function ($row) {
            $spec = $row->ledgerSpec();
            PaymentLedger::sync($spec['module'], $row->id, (string) $spec['number'], $spec['direction'], 0, [], false);
            PaymentLedger::syncAccounts([$row->account_id]);
        });
    }

    /** The cash rows this payment owns, if any, are not frozen. */
    public function assertNotReconciled(string $verb = 'changed'): void
    {
        if (!$this->exists) {
            return;
        }

        \App\Lib\Reconciliation::assertRowsFree((int) $this->ledgerSpec()['module'], $this->id, $verb);
    }

    public function assertYearAcceptsCash(): void
    {
        $spec = $this->ledgerSpec();

        if (round((float) $spec['amount'], 2) > 0) {
            FinancialYears::guard($spec['date']);
        }
    }

    public function postToLedger(): void
    {
        $spec = $this->ledgerSpec();

        PaymentLedger::sync($spec['module'], $this->id, (string) $spec['number'], $spec['direction'], round((float) $spec['amount'], 2), [
            'date'              => $spec['date'] ?: date('Y-m-d'),
            'account_id'        => $this->account_id,
            'payment_method_id' => $this->payment_method_id,
            'client_id'         => $spec['client'],
            'note'              => $spec['note'],
        ], false);

        PaymentLedger::syncAccounts([$this->account_id, $this->getOriginal('account_id')]);
    }
}
