<?php

namespace App\Lib;

/**
 * An amount written out the way it is on a Bangladeshi cheque:
 * "Taka Four Thousand Five Hundred Seventy and Eighty Two Paisa Only".
 *
 * Counts in thousand, lakh and crore. The sign is dropped — the caller says
 * which way the money is owed.
 */
class TakaInWords
{
    private const ONES = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten',
        'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];

    private const TENS = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

    public static function of(float|int|string|null $amount): string
    {
        // In whole paisa, so that 0.1 + 0.2 cannot lose one.
        $total = (int) round(abs((float) $amount) * 100);
        $taka  = intdiv($total, 100);
        $paisa = $total % 100;

        $words = 'Taka ' . ($taka ? self::number($taka) : 'Zero');

        if ($paisa) {
            $words .= ' and ' . self::number($paisa) . ' Paisa';
        }

        return $words . ' Only';
    }

    private static function number(int $n): string
    {
        $parts = [];

        // A crore count can itself run into thousands of crore.
        if ($n >= 10000000) {
            $parts[] = self::number(intdiv($n, 10000000)) . ' Crore';
            $n %= 10000000;
        }

        foreach ([100000 => 'Lakh', 1000 => 'Thousand', 100 => 'Hundred'] as $size => $name) {
            if ($n >= $size) {
                $parts[] = self::number(intdiv($n, $size)) . ' ' . $name;
                $n %= $size;
            }
        }

        if ($n >= 20) {
            $parts[] = trim(self::TENS[intdiv($n, 10)] . ' ' . self::ONES[$n % 10]);
        } elseif ($n > 0) {
            $parts[] = self::ONES[$n];
        }

        return implode(' ', $parts);
    }
}
