<?php

namespace App\Lib;

use App\Models\PasswordReset;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Customer / supplier portal password reset, in two steps, both kept in
 * `password_resets` — the same design as `AdminPasswordCode`:
 *
 *  1. a 6 digit code is mailed; entering it swaps the row to a long random link token;
 *  2. the link token sets the new password, and the row is deleted.
 *
 * Only hashes are stored, and the two kinds are hashed apart so a mailed code can
 * never be used as a link token (which would skip the attempt limit). A code lives
 * MINUTES, allows MAX_ATTEMPTS wrong guesses, and is single use. Before this the
 * code was stored in plain text, never expired, had no attempt limit, and the reset
 * looked the row up by code alone — so any 6 digit guess took over whichever account
 * had a code outstanding.
 *
 * `password_resets` has no primary key, so every write here goes through the query
 * builder on `email`.
 */
class UserPasswordCode
{
    public const MINUTES = 15;

    public const MAX_ATTEMPTS = 5;

    /** Replaces any earlier code for this address and returns the new one. */
    public static function issue(string $email): string
    {
        static::revoke($email);

        $code = (string) random_int(100000, 999999);

        $reset = new PasswordReset();
        $reset->email = $email;
        $reset->token = static::hash('code', $email . '|' . $code);
        $reset->created_at = Carbon::now();
        $reset->save();

        return $code;
    }

    /** The link token when the code is right, otherwise null. Too many misses burn the code. */
    public static function exchange(string $email, string $code): ?string
    {
        $reset = static::active()->where('email', $email)->orderByDesc('created_at')->first();
        if (!$reset) {
            return null;
        }

        // Counted per issued code (its stored hash is unique to it), so a fresh code starts a fresh count.
        $key = 'user_reset_attempts_' . sha1($email . '|' . $reset->token);
        Cache::add($key, 0, now()->addMinutes(static::MINUTES));
        if (Cache::increment($key) > static::MAX_ATTEMPTS) {
            static::revoke($email);

            return null;
        }

        if (!hash_equals((string) $reset->token, static::hash('code', $email . '|' . $code))) {
            return null;
        }

        $token = Str::random(48);
        // The clock restarts so there is time to type the new password.
        PasswordReset::where('email', $email)->update([
            'token'      => static::hash('link', $token),
            'created_at' => Carbon::now(),
        ]);

        return $token;
    }

    /** The reset row a link token belongs to, while it is still live. */
    public static function find(?string $token): ?PasswordReset
    {
        if (!$token) {
            return null;
        }

        return static::active()->where('token', static::hash('link', $token))->first();
    }

    public static function revoke(string $email): void
    {
        PasswordReset::where('email', $email)->delete();
    }

    private static function active()
    {
        return PasswordReset::where('created_at', '>=', Carbon::now()->subMinutes(static::MINUTES));
    }

    /** 40 characters: the width of the `token` column. */
    private static function hash(string $kind, string $value): string
    {
        return hash_hmac('sha1', $kind . '|' . $value, config('app.key'));
    }
}
