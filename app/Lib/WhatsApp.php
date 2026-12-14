<?php

namespace App\Lib;

class WhatsApp
{
    /** The number as wa.me wants it: digits only, with the country code. */
    public static function number(?string $typed): ?string
    {
        $number = preg_replace('/\D+/', '', (string) $typed);

        // A local mobile number is eleven digits starting 0; wa.me needs 880…
        if (strlen($number) === 11 && str_starts_with($number, '0')) {
            $number = '88' . $number;
        }

        return strlen($number) >= 10 ? $number : null;
    }

    public static function link(?string $typed, ?string $message = null): ?string
    {
        if (!$number = self::number($typed)) {
            return null;
        }

        return 'https://wa.me/' . $number . ($message ? '?text=' . rawurlencode($message) : '');
    }
}
