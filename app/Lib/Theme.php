<?php

namespace App\Lib;

use Illuminate\Support\Facades\Auth;

/**
 * Resolves the theme in force for whoever is looking at the page.
 *
 * One rule, in one place: the signed-in account's own preference wins; if it
 * has none, the organisation default from general settings applies. Every
 * portal calls this, so admin, employee and customer cannot drift apart.
 */
class Theme
{
    /** Guards checked in order — the first signed-in one owns the preference. */
    private const GUARDS = ['admin', 'employee', 'web'];

    /** Accents offered in the picker. Free-form hex is still accepted. */
    public const PRESETS = [
        'Indigo' => '#3461ff',
        'Violet' => '#7c3aed',
        'Teal'   => '#0d9488',
        'Emerald'=> '#059669',
        'Amber'  => '#d97706',
        'Rose'   => '#e11d48',
        'Slate'  => '#475569',
        'Cyan'   => '#0891b2',
    ];

    public const MODES = ['light', 'dark', 'system'];

    /** The account whose preference applies, or null when nobody is signed in. */
    public static function account()
    {
        foreach (self::GUARDS as $guard) {
            if (Auth::guard($guard)->check()) {
                return Auth::guard($guard)->user();
            }
        }

        return null;
    }

    /** Effective accent colour, always a usable hex. */
    public static function color(): string
    {
        $own = self::account()?->theme_color;

        return self::sanitizeColor($own ?: gs('theme_color') ?: '#3461ff');
    }

    /** Effective mode: light, dark or system. */
    public static function mode(): string
    {
        $own = self::account()?->theme_mode;

        return self::sanitizeMode($own ?: gs('theme_mode') ?: 'light');
    }

    /**
     * Only ever emit a colour we have validated — this value is written into a
     * style attribute, so an unchecked string would be an injection point.
     */
    public static function sanitizeColor(?string $value): string
    {
        $value = trim((string) $value);

        return preg_match('/^#[0-9a-fA-F]{6}$/', $value) ? strtolower($value) : '#3461ff';
    }

    public static function sanitizeMode(?string $value): string
    {
        $value = strtolower(trim((string) $value));

        return in_array($value, self::MODES, true) ? $value : 'light';
    }

    /**
     * Whether the current account can store a preference at all. A guest on the
     * public site can still switch — it just lives in their browser.
     */
    public static function canPersist(): bool
    {
        return self::account() !== null;
    }
}
