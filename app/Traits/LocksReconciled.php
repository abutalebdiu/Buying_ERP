<?php

namespace App\Traits;

use App\Models\Account\BankReconciliation;
use Illuminate\Validation\ValidationException;

/**
 * A cash book row agreed with the bank cannot be changed — Step 5 of
 * docs/service-and-banking-plan.md.
 *
 * The same shape as `LocksClosedYears`, and for the same reason: once somebody
 * has signed off that the statement and the books agree, moving one of those
 * rows makes the signature a lie. The reconciliation has to be reopened first,
 * which is the super admin's decision and leaves a record.
 *
 * The check is on the row's **original** reconciliation, so ticking a free row
 * onto an open reconciliation is allowed while changing a frozen one is not.
 * `BankReconciliation::$releasing` is the one way past it, set only while a
 * reopen is un-ticking its own rows.
 */
trait LocksReconciled
{
    public static function bootLocksReconciled(): void
    {
        static::saving(fn ($row) => $row->assertNotReconciled('changed'));
        static::deleting(fn ($row) => $row->assertNotReconciled('deleted'));
    }

    public function assertNotReconciled(string $verb = 'changed'): void
    {
        if (BankReconciliation::$releasing) {
            return;
        }

        // The original, so the row being ticked ONTO a reconciliation is fine.
        $id = (int) ($this->exists ? $this->getOriginal('reconciliation_id') : 0);

        if (!$id || !in_array($id, BankReconciliation::closedIds(), true)) {
            return;
        }

        $statement = BankReconciliation::find($id);

        throw ValidationException::withMessages([
            'reconciliation' => 'This entry was agreed with the bank statement of '
                . ($statement?->statement_date?->format('d M Y') ?? 'a closed reconciliation')
                . ', so it cannot be ' . $verb . '. Reopen that reconciliation first.',
        ]);
    }
}
