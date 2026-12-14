<?php

namespace App\Lib;

/**
 * Number display for screens made by `php artisan erp:make-crud`.
 * Shows a stored decimal(18,6) like 121.500000 as 121.50, keeping real digits (0.123456).
 */
class ErpFormat
{
    public static function number($value, int $scale = 2, int $minDecimals = 2): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        $text = number_format((float) $value, $scale, '.', ',');
        if ($scale > $minDecimals) {
            $text = rtrim($text, '0');
            $decimals = strlen(substr(strrchr($text, '.') ?: '.', 1));
            if ($decimals < $minDecimals) {
                $text .= str_repeat('0', $minDecimals - $decimals);
            }
            $text = rtrim($text, '.');
        }

        return $text;
    }
}
