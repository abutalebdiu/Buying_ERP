<?php

namespace App\Lib;

use App\Models\Order\Purchse;
use Illuminate\Validation\ValidationException;

/**
 * What goods sent back to a supplier are worth.
 *
 * Discount, AIT and VAT follow the purchase in proportion to the goods returned;
 * the return that sends back the last of the purchase takes whatever is left.
 * Transport is not refunded unless it is entered. All four can be overridden.
 *
 * resources/views/admin/orders/purchasereturns/form.blade.php mirrors this.
 */
class PurchaseReturnValue
{
    /**
     * @param  array  $others    discount, ait, vat, transport, total already on the purchase's other returns
     * @param  array  $override  discount_amount, ait_amount, vat_amount, transport_amount as typed
     */
    public static function calculate(Purchse $purchase, float $gross, bool $completes, array $others, array $override): array
    {
        $gross = round($gross, 2);
        $ratio = (float) $purchase->sub_total > 0 ? $gross / (float) $purchase->sub_total : 0;
        $typed = fn (string $field) => isset($override[$field]) && $override[$field] !== '' ? (float) $override[$field] : null;
        $out   = [];

        foreach (['discount', 'ait', 'vat'] as $key) {
            $auto = $completes
                ? max(0, (float) $purchase->$key - $others[$key])
                : (float) $purchase->$key * $ratio;

            $out[$key . '_amount'] = round($typed($key . '_amount') ?? $auto, 2);
        }

        $out['transport_amount'] = round($typed('transport_amount') ?? 0, 2);

        if ($out['transport_amount'] > (float) $purchase->transport_cost - $others['transport'] + 0.009) {
            self::fail('transport_amount', 'Transport refunded cannot be more than the transport cost left on the purchase.');
        }

        $total = round($gross - $out['discount_amount'] + $out['ait_amount'] + $out['vat_amount'] + $out['transport_amount'], 2);
        $room  = round((float) $purchase->totalamount - $others['total'], 2);

        if ($total < 0) {
            self::fail('discount_amount', 'The discount cannot be more than the value of the returned goods.');
        }

        // Rounding across several returns can leave the last one a paisa or two over.
        if ($total > $room && $total - $room <= 0.05) {
            $total = $room;
        }

        if ($total > $room + 0.001) {
            self::fail('total_amount', 'The return (' . number_format($total, 2) . ') is more than what is left on the purchase (' . number_format($room, 2) . ').');
        }

        return $out + ['amount' => $total];
    }

    private static function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
