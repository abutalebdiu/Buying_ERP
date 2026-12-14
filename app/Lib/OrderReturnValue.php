<?php

namespace App\Lib;

use App\Models\Order\Order;
use Illuminate\Validation\ValidationException;

/**
 * What a set of returned goods is worth.
 *
 * The customer gets back what they paid for those goods, so the order's
 * discount, AIT and VAT are carried over in proportion to the goods returned.
 * The return that brings back the last of the order takes whatever is left, so
 * a fully returned order nets to exactly zero. The three figures may be
 * overridden on the form.
 *
 * resources/views/admin/orders/orderreturns/form.blade.php mirrors this.
 */
class OrderReturnValue
{
    /**
     * @param  bool   $completes  true when nothing of the order is left afterwards
     * @param  array  $others     discount, ait, vat, total already on the order's other returns
     * @param  array  $override   discount_amount, ait_amount, vat_amount as typed (null = automatic)
     */
    public static function calculate(Order $order, float $gross, bool $completes, array $others, array $override): array
    {
        $gross = round($gross, 2);
        $ratio = (float) $order->sub_total > 0 ? $gross / (float) $order->sub_total : 0;
        $out   = [];

        foreach (['discount' => 'discount', 'ait' => 'AIT', 'vat' => 'VAT'] as $key => $label) {
            $field = $key . '_amount';
            // What the order still carries once its other returns have taken their share. A return
            // can hand back no more discount, AIT or VAT than that: typing more drove the order's tax
            // negative, overstated profit, and debited VAT Payable beyond what the invoice ever credited.
            $left  = max(0, round((float) $order->$field - $others[$key], 2));
            $auto  = $completes ? $left : (float) $order->$field * $ratio;
            $typed = isset($override[$field]) && $override[$field] !== '';

            if ($typed && round((float) $override[$field], 2) > $left + 0.009) {
                self::fail($field, 'The ' . $label . ' on a return cannot be more than what is still on the order ('
                    . number_format($left, 2) . ').');
            }

            // Rounding across several returns can leave an automatic figure a paisa over what is left.
            $out[$field] = round($typed ? (float) $override[$field] : min($auto, $left), 2);
        }

        $total = round($gross - $out['discount_amount'] + $out['ait_amount'] + $out['vat_amount'], 2);
        $room  = round((float) $order->totalamount - $others['total'], 2);

        if ($total < 0) {
            self::fail('discount_amount', 'The discount cannot be more than the value of the returned goods.');
        }

        // Rounding across several returns can leave the last one a paisa or two over.
        // SAL-06: the paisa comes off the parts as well, VAT first, then AIT, then it is added to the
        // discount, so the breakdown still adds up to the total instead of being a few paisa off it.
        if ($total > $room && $total - $room <= 0.05) {
            $excess = round($total - $room, 2);

            foreach (['vat_amount', 'ait_amount'] as $field) {
                $take = min($excess, $out[$field]);
                $out[$field] = round($out[$field] - $take, 2);
                $excess = round($excess - $take, 2);
            }

            $out['discount_amount'] = round($out['discount_amount'] + $excess, 2);
            $total = $room;
        }

        if ($total > $room + 0.001) {
            self::fail('total_amount', 'The return (' . number_format($total, 2) . ') is more than what is left on the order (' . number_format($room, 2) . ').');
        }

        return $out + ['totalamount' => $total];
    }

    private static function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
