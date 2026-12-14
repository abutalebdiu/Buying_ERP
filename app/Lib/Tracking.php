<?php

namespace App\Lib;

/**
 * The Google Analytics, Facebook Pixel and site-verification codes. Only the
 * code is stored, in a strict shape, never a script: whatever is saved here is
 * printed on every public page.
 */
class Tracking
{
    /** key => [label, pattern, example] */
    public const FIELDS = [
        'ga4'                 => ['Google Analytics 4 Measurement ID', '/^G-[A-Z0-9]{4,20}$/', 'G-XXXXXXXXXX'],
        'pixel'               => ['Facebook Pixel ID', '/^[0-9]{5,20}$/', '123456789012345'],
        'google_verification' => ['Google Search Console verification code', '/^[A-Za-z0-9_\-]{10,100}$/', 'content value of the google-site-verification tag'],
        'facebook_domain'     => ['Facebook domain verification code', '/^[a-z0-9]{10,100}$/', 'content value of the facebook-domain-verification tag'],
    ];

    /** The code itself, even when the whole meta tag was pasted in. */
    public static function clean(string $value): string
    {
        $value = trim($value);

        if (preg_match('/content\s*=\s*["\']([^"\']+)["\']/i', $value, $match)) {
            return trim($match[1]);
        }

        return $value;
    }

    /** A saved code, or null. Checked again on the way out. */
    public static function get(string $key): ?string
    {
        $value = (string) (Seo::settings()[$key] ?? '');

        return preg_match(self::FIELDS[$key][1], $value) ? $value : null;
    }
}
