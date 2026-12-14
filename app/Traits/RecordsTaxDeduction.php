<?php

namespace App\Traits;

use App\Models\Account\Account;
use App\Models\Account\TaxDeduction;
use App\Models\Account\TransactionHistory;
use Illuminate\Http\Request;

/**
 * Shared VAT / AIT deducted-at-source handling for both payment sides.
 *
 * The sales side and the purchase side differ only in who did the withholding,
 * so the recording is identical and lives here rather than being written twice
 * and drifting.
 *
 * A deduction settles the invoice without cash: `less_amount` (vat + ait + other)
 * already counts toward the paid amount everywhere, and nothing here touches the
 * bank account the cash went into. What it does add is a row per tax in
 * tax_deductions plus a ledger entry against the matching holding account, so
 * the amount is visible as an asset (sales) or a liability (purchase) instead of
 * quietly disappearing off the books.
 */
trait RecordsTaxDeduction
{
    /**
     * The three parts of a less_amount, validated and normalised.
     *
     * @return array{vat: float, ait: float, other: float, less: float}
     */
    protected function deductionParts(Request $request): array
    {
        $vat   = max(0, (float) $request->input('vat_deducted_amount', 0));
        $ait   = max(0, (float) $request->input('ait_deducted_amount', 0));
        $other = max(0, (float) $request->input('other_less_amount', 0));

        return [
            'vat'   => $vat,
            'ait'   => $ait,
            'other' => $other,
            'less'  => round($vat + $ait + $other, 2),
        ];
    }

    /**
     * The columns a payment row carries for its deduction.
     *
     * less_amount stays the TOTAL, because Order::paidamount(),
     * CustomerCalculateTrait, ManageCustomerController and the exports all read
     * it and must keep meaning "settled without cash".
     */
    protected function deductionColumns(Request $request): array
    {
        $parts = $this->deductionParts($request);

        return [
            'less_amount'         => $parts['less'],
            'vat_deducted_amount' => $parts['vat'],
            'ait_deducted_amount' => $parts['ait'],
            'other_less_amount'   => $parts['other'],
            'vat_challan_no'      => $parts['vat'] > 0 ? $request->input('vat_challan_no') : null,
            'ait_challan_no'      => $parts['ait'] > 0 ? $request->input('ait_challan_no') : null,
        ];
    }

    /**
     * Write the tax_deductions rows and their ledger entries for one payment.
     *
     * Always clears what was there first, so an edit restates rather than
     * doubling up — a payment edited from 5,000 VAT to 3,000 must not leave the
     * original 5,000 sitting in the holding account.
     */
    protected function syncTaxDeductions(
        Request $request,
        string $direction,
        string $paymentTable,
        int $paymentId,
        ?int $documentId,
        ?int $partyId,
        ?string $date = null
    ): void {
        $this->clearTaxDeductions($paymentTable, $paymentId);

        $parts = $this->deductionParts($request);
        $date  = $date ?: ($request->date ?: date('Y-m-d'));

        foreach (['VAT' => $parts['vat'], 'AIT' => $parts['ait']] as $taxType => $amount) {
            if ($amount <= 0) {
                continue;
            }

            $accountId = TaxDeduction::accountIdFor($direction, $taxType);

            $deduction = TaxDeduction::create([
                'direction'     => $direction,
                'tax_type'      => $taxType,
                'payment_table' => $paymentTable,
                'payment_id'    => $paymentId,
                'document_id'   => $documentId,
                'party_id'      => $partyId,
                'account_id'    => $accountId,
                'amount'        => $amount,
                'challan_no'    => $request->input(strtolower($taxType) . '_challan_no'),
                'date'          => $date,
                'note'          => $request->input('note'),
                'entry_id'      => auth('admin')->id(),
                'status'        => 'Settled',
            ]);

            $this->writeDeductionLedger($deduction, $direction, $taxType, $accountId, $amount, $date, $request);
        }
    }

    /**
     * Remove a payment's deduction rows and their ledger entries.
     *
     * The work is on the model, so a payment deleted outside a controller
     * unwinds its challans as well; see `TaxDeduction::clearFor()`.
     */
    protected function clearTaxDeductions(string $paymentTable, int $paymentId): void
    {
        TaxDeduction::clearFor($paymentTable, $paymentId);
    }

    /**
     * One ledger row per deduction, against its holding account.
     *
     * Credit either way: a sales deduction increases what the government owes
     * us, a purchase deduction increases what we owe the government. Both make
     * the holding account's balance go up — the account's name says which way it
     * points, the sign does not.
     */
    protected function writeDeductionLedger(
        TaxDeduction $deduction,
        string $direction,
        string $taxType,
        ?int $accountId,
        float $amount,
        string $date,
        Request $request
    ): void {
        $moduleId = TaxDeduction::MODULE_IDS[$direction][$taxType] ?? null;

        if (! $moduleId || ! $accountId) {
            return;
        }

        $account = Account::find($accountId);

        if (! $account) {
            return;
        }

        // balance() already includes the deduction row saved just before this.
        $preBalance = $account->balance($account->id) - $amount;

        $ledger                    = new TransactionHistory();
        $ledger->invoice_no        = 'TDS' . $deduction->id;
        $ledger->reference_no      = $deduction->challan_no ?: '';
        $ledger->date              = $date;
        $ledger->year              = date('Y', strtotime($date));
        $ledger->module_id         = $moduleId;
        $ledger->module_invoice_id = $deduction->id;
        $ledger->amount            = $amount;
        $ledger->main_amount       = $amount;
        $ledger->advance_amount    = 0;
        $ledger->cdf_type          = 'credit';
        $ledger->account_id        = $accountId;
        $ledger->client_id         = $deduction->party_id;
        $ledger->note              = trim($taxType . ' deducted at source. ' . (string) $request->input('note'));
        $ledger->pre_balance       = $preBalance;
        $ledger->entry_id          = auth('admin')->id();
        $ledger->status            = 'Settled';
        $ledger->save();

        $ledger->txt_no = 'TNH000' . $ledger->id;
        $ledger->save();

        $account->main_balance = $preBalance + $amount;
        $account->save();

        $ledger->per_balance = $account->main_balance;
        $ledger->save();
    }

    /**
     * Guard: you cannot withhold more tax than the invoice actually carries.
     *
     * Returns an error message, or null when the split is acceptable. Partial
     * deduction is normal, so only the upper bound is checked.
     */
    protected function deductionExceedsDocument(Request $request, ?float $vatOnDocument, ?float $aitOnDocument): ?string
    {
        $parts = $this->deductionParts($request);

        if ($vatOnDocument !== null && $parts['vat'] > round($vatOnDocument, 2) + 0.01) {
            return 'VAT deducted (' . number_format($parts['vat'], 2) . ') is more than the VAT on this document ('
                . number_format($vatOnDocument, 2) . ').';
        }

        if ($aitOnDocument !== null && $parts['ait'] > round($aitOnDocument, 2) + 0.01) {
            return 'AIT deducted (' . number_format($parts['ait'], 2) . ') is more than the AIT on this document ('
                . number_format($aitOnDocument, 2) . ').';
        }

        return null;
    }
}
