<?php

namespace App\Lib;

use App\Models\Account\TaxDeduction;
use App\Models\Service\ServiceInvoice;

/**
 * One service bill, explained — Step 1 of docs/service-and-banking-plan.md.
 *
 * The same job `App\Lib\OrderSummary` does for a sale: what was billed, what
 * it was made of, how it has been settled, and what is left. The bill screen,
 * the receive form and the service reports all read this, so they cannot
 * disagree about what a customer owes.
 */
class ServiceSummary
{
    public const WITH = ['customer:id,name,company_name,mobile', 'month:id,name', 'year:id,name', 'payments'];

    /**
     * @return array{
     *   invoice: ServiceInvoice, base: float, discount: float, vat: float, ait: float,
     *   billed: float, cash: float, vat_cut: float, ait_cut: float, other: float,
     *   less: float, settled: float, due: float, percent: float,
     *   vat_pending: float, ait_pending: float
     * }
     */
    public static function of(ServiceInvoice $invoice): array
    {
        $payments = $invoice->relationLoaded('payments')
            ? $invoice->payments
            : $invoice->payments()->get();

        $sum = fn (string $column) => round((float) $payments->sum($column), 2);

        $vat = round((float) $invoice->vat_amount, 2);
        $ait = round((float) $invoice->ait_amount, 2);

        $billed  = $invoice->billed();
        $cash    = $sum('amount');
        $vatCut  = $sum('vat_deducted_amount');
        $aitCut  = $sum('ait_deducted_amount');
        $other   = $sum('other_less_amount');
        $less    = $sum('less_amount');
        $settled = round($cash + $less, 2);

        return [
            'invoice'  => $invoice,
            'base'     => round((float) $invoice->sub_total, 2),
            'discount' => round((float) $invoice->discount_amount, 2),
            'vat'      => $vat,
            'ait'      => $ait,
            'billed'   => $billed,
            'cash'     => $cash,
            'vat_cut'  => $vatCut,
            'ait_cut'  => $aitCut,
            'other'    => $other,
            'less'     => $less,
            'settled'  => $settled,
            'due'      => round($billed - $settled, 2),
            'percent'  => $billed > 0 ? min(100, round($settled / $billed * 100, 1)) : 0.0,
            // What the customer could still withhold: billed less withheld.
            'vat_pending' => round(max(0, $vat - $vatCut), 2),
            'ait_pending' => round(max(0, $ait - $aitCut), 2),
        ];
    }

    /**
     * What each of the four buttons on the receive form should fill in.
     *
     * The same four the sales order screen offers, so somebody who knows one
     * screen knows the other.
     *
     * @return array<string, array{label: string, cash: float, vat: float, ait: float, hint: string}>
     */
    public static function scenarios(ServiceInvoice $invoice): array
    {
        $summary = self::of($invoice);
        $due     = max(0, $summary['due']);
        $vat     = min($summary['vat_pending'], $due);
        $ait     = min($summary['ait_pending'], max(0, $due - $vat));

        $cash = fn (float ...$cuts) => round(max(0, $due - array_sum($cuts)), 2);

        return [
            'full' => [
                'label' => 'Full Bill',
                'cash'  => $cash(), 'vat' => 0.0, 'ait' => 0.0,
                'hint'  => 'The customer pays everything, including VAT and AIT.',
            ],
            'both' => [
                'label' => 'VAT & AIT Deducted',
                'cash'  => $cash($vat, $ait), 'vat' => $vat, 'ait' => $ait,
                'hint'  => 'The customer withholds both and gives you the challans.',
            ],
            'ait' => [
                'label' => 'Only AIT Deducted',
                'cash'  => $cash($ait), 'vat' => 0.0, 'ait' => $ait,
                'hint'  => 'AIT withheld, VAT paid to you.',
            ],
            'vat' => [
                'label' => 'Only VAT Deducted',
                'cash'  => $cash($vat), 'vat' => $vat, 'ait' => 0.0,
                'hint'  => 'VAT withheld, AIT paid to you.',
            ],
        ];
    }

    /** The challans recorded against this bill, for the bill screen. */
    public static function deductions(ServiceInvoice $invoice)
    {
        return TaxDeduction::where('direction', 'service')
            ->where('document_id', $invoice->id)
            ->orderBy('date')->orderBy('id')->get();
    }
}
