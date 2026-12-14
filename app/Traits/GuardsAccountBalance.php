<?php

namespace App\Traits;

use App\Lib\Funds;
use Illuminate\Validation\ValidationException;

/**
 * Money cannot leave an account that does not hold it.
 *
 * The model says what it takes out in outgoing(): [account id, amount].
 * Query-builder inserts and updates bypass this.
 */
trait GuardsAccountBalance
{
    public static function bootGuardsAccountBalance(): void
    {
        static::saving(fn ($row) => $row->assertAccountCanPay());
    }

    public function assertAccountCanPay(): void
    {
        [$account, $amount] = $this->outgoing();
        $amount = round((float) $amount, 2);

        if ($amount <= 0 || !$account) {
            return;
        }

        // What this row already takes from the same account is still available to it.
        $held = 0.0;

        if ($this->exists) {
            [$wasAccount, $wasAmount] = (new static())->setRawAttributes($this->getRawOriginal())->outgoing();

            if ((int) $wasAccount === (int) $account) {
                $held = round((float) $wasAmount, 2);
            }

            // Paying the same or less is always allowed.
            if ($held > 0 && $amount <= $held) {
                return;
            }
        }

        // ACC-10. Two requests paying from the same account at once each read the balance before either had written, and
        // both passed. Lock the account row FIRST, so the second waits for the first to commit, then read the balance.
        // It works inside a transaction (the lock lasts until commit/rollback) and is taken before the balance sums on
        // purpose: InnoDB fixes a transaction's read snapshot at its first ordinary SELECT, and a locking read does not
        // fix it, so a caller that has not read anything else yet sees the other request's committed rows.
        Funds::lockAccount((int) $account);

        $available = Funds::available((int) $account) + $held;

        if ($amount > $available + 0.009) {
            throw ValidationException::withMessages([
                'amount' => 'The account holds only ' . number_format(max(0, $available), 2) . '.',
            ]);
        }
    }
}
