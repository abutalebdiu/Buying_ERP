<?php

namespace App\Models\Account;

use App\Models\Admin;
use App\Models\User;
use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;

/**
 * One line of VAT or AIT deducted at source.
 *
 *   direction = 'sales'    a customer withheld it from our invoice, deposited it
 *                          on our behalf and owes us the certificate/challan.
 *                          An asset: we claim it back.
 *
 *   direction = 'purchase' we withheld it while paying a supplier and owe it to
 *                          the government. A liability until deposited.
 *
 * Written alongside the payment it came from, never typed in on its own — the
 * payment is what settles the invoice, this only records what the deduction was
 * made up of so it can be filed.
 */
class TaxDeduction extends Model
{
    use \App\Traits\ComparesNumericStrings;

    use Searchable;

    protected $guarded = [];

    protected $casts = [
        'amount' => 'float',
        'date'   => 'date',
    ];

    public const SALES_ACCOUNTS = [
        'VAT' => 'VAT Receivable (Deducted at Source)',
        'AIT' => 'AIT Receivable (Deducted at Source)',
    ];

    public const PURCHASE_ACCOUNTS = [
        'VAT' => 'VAT Payable (Withheld from Supplier)',
        'AIT' => 'AIT Payable (Withheld from Supplier)',
    ];

    /** Ledger module ids, matching the migration. */
    public const MODULE_IDS = [
        'sales'    => ['VAT' => 30, 'AIT' => 31],
        'purchase' => ['VAT' => 32, 'AIT' => 33],
        // Service tax lands in the same holding accounts as sales tax, but
        // settles 1125 Service Bills Receivable rather than 1120, so the
        // journal needs to be able to tell them apart.
        'service'  => ['VAT' => 36, 'AIT' => 37],
    ];

    /**
     * Remove a payment's deduction rows and their ledger entries.
     *
     * Lives here rather than only on `App\Traits\RecordsTaxDeduction` so that
     * anything which deletes a payment outside a controller — a payment model's
     * own `deleted` hook, which a bounced cheque goes through — can unwind the
     * challans too. Calling it twice is harmless: the second call finds nothing.
     */
    public static function clearFor(string $paymentTable, int $paymentId): void
    {
        $existing = self::where('payment_table', $paymentTable)->where('payment_id', $paymentId)->get();

        foreach ($existing as $deduction) {
            $moduleId = self::MODULE_IDS[$deduction->direction ?? ''][$deduction->tax_type ?? ''] ?? null;

            if ($moduleId) {
                // Matched on module AND row id together: module_invoice_id is
                // only a row id and is not unique across modules on its own.
                //
                // Deleted one at a time through the model: a query-builder
                // delete fires no events, which would skip the closed-year lock
                // and leave the journal entry behind.
                foreach (TransactionHistory::where('module_id', $moduleId)
                    ->where('module_invoice_id', $deduction->id)->get() as $ledgerRow) {
                    $ledgerRow->delete();
                }
            }

            $deduction->delete();
        }

        \App\Lib\PaymentLedger::syncAccounts($existing->pluck('account_id')->all());
    }

    public function scopeSettled($query)
    {
        return $query->where('status', 'Settled');
    }

    public function scopeSales($query)
    {
        return $query->where('direction', 'sales');
    }

    public function scopePurchase($query)
    {
        return $query->where('direction', 'purchase');
    }

    public function account()
    {
        return $this->belongsTo(Account::class, 'account_id');
    }

    /** Customer on a sales deduction, supplier on a purchase one. */
    public function party()
    {
        return $this->belongsTo(User::class, 'party_id');
    }

    public function entryuser()
    {
        return $this->belongsTo(Admin::class, 'entry_id');
    }

    /** Titles of the accounts that hold withheld tax; their balance is not cash. */
    public static function holdingTitles(): array
    {
        return array_merge(array_values(self::SALES_ACCOUNTS), array_values(self::PURCHASE_ACCOUNTS));
    }

    /** The holding account for a direction/tax pair, by title. */
    public static function accountIdFor(string $direction, string $taxType): ?int
    {
        // Service withholding is the customer keeping our tax, exactly as on a
        // sale, so it uses the sales holding accounts.
        $titles = in_array($direction, ['sales', 'service'], true)
            ? self::SALES_ACCOUNTS
            : self::PURCHASE_ACCOUNTS;
        $title  = $titles[$taxType] ?? null;

        if (! $title) {
            return null;
        }

        // Without its holding account a deduction would never reach the books.
        $account = Account::firstOrCreate(
            ['title' => $title],
            ['status' => 'Active', 'opening_balance' => 0, 'main_balance' => 0]
        );

        // And without a place in the chart it would never reach the journal:
        // CashJournal has no account to post the deduction against, so the
        // withheld tax would silently never settle the invoice.
        if (!$account->ledger_account_id && $code = \App\Lib\ChartOfAccounts::TAX_ACCOUNTS[$title] ?? null) {
            $account->forceFill([
                'ledger_account_id' => LedgerAccount::where('code', $code)->value('id'),
            ])->save();
        }

        return $account->id;
    }
}
