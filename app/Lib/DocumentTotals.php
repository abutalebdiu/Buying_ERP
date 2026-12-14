<?php

namespace App\Lib;

use Illuminate\Validation\ValidationException;

/**
 * The one place quotation and sale-order money is calculated.
 *
 * The totals posted by the browser are never saved; they are recalculated here.
 * public/assets/admin/js/document-form.js mirrors this for the live preview —
 * change both together.
 *
 *   base  = sub total − discount
 *   AIT   = percentage is grossed up: base × r / (100 − r)
 *   VAT   = percentage of (base + AIT)
 *   grand = base + AIT + VAT
 */
class DocumentTotals
{
    public static function line(float $price, float $qty): float
    {
        return round($price * $qty, 2);
    }

    /** @return array the header columns shared by quotations and orders */
    public static function calculate(float $subTotal, array $input): array
    {
        $subTotal = round($subTotal, 2);
        $out      = ['sub_total' => $subTotal];

        foreach (['discount', 'ait', 'vat'] as $key) {
            $out[$key . '_type'] = ($input[$key . '_type'] ?? 'Fixed') === 'Percentage' ? 'Percentage' : 'Fixed';
            $out[$key]           = round((float) ($input[$key] ?? 0), 2);
        }

        foreach (['discount' => 100, 'ait' => 99.99, 'vat' => 100] as $key => $max) {
            if ($out[$key . '_type'] === 'Percentage' && $out[$key] > $max) {
                self::fail($key, strtoupper($key) . " percentage cannot be more than {$max}.");
            }
        }

        $percent = fn ($key) => $out[$key . '_type'] === 'Percentage';

        $discount = round($percent('discount') ? $subTotal * $out['discount'] / 100 : $out['discount'], 2);

        if ($discount > $subTotal) {
            self::fail('discount', 'Discount cannot be more than the sub total.');
        }

        $base = $subTotal - $discount;
        $ait  = round($percent('ait') ? $base * $out['ait'] / (100 - $out['ait']) : $out['ait'], 2);
        $vat  = round($percent('vat') ? ($base + $ait) * $out['vat'] / 100 : $out['vat'], 2);

        return $out + [
            'discount_amount' => $discount,
            'ait_amount'      => $ait,
            'vat_amount'      => $vat,
            'totalamount'     => round($base + $ait + $vat, 2),
        ];
    }

    /**
     * A purchase carries flat amounts, as printed on the supplier's invoice:
     * total = sub total − discount + AIT + VAT + transport.
     */
    public static function purchase(float $subTotal, array $input): array
    {
        $out = ['sub_total' => round($subTotal, 2)];

        foreach (['discount', 'ait', 'vat', 'transport_cost'] as $key) {
            $out[$key] = round((float) ($input[$key] ?? 0), 2);
        }

        if ($out['discount'] > $out['sub_total']) {
            self::fail('discount', 'Discount cannot be more than the sub total.');
        }

        return $out + [
            'totalamount' => round($out['sub_total'] - $out['discount'] + $out['ait'] + $out['vat'] + $out['transport_cost'], 2),
        ];
    }

    private static function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
