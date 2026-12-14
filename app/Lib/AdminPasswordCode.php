<?php

namespace App\Lib;

use App\Constants\Status;
use App\Models\AdminPasswordReset;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Admin password reset in two steps, both kept in `admin_password_resets`:
 * a 6 digit code is mailed, and entering it swaps the row to a long random
 * link token. Only hashes are stored, and the two kinds are hashed apart so a
 * mailed code can never be used as a link token (which would skip the attempt limit).
 */
class AdminPasswordCode
{
    public const MINUTES = 15;

    public const MAX_ATTEMPTS = 5;

    /** Replaces any earlier code for this address and returns the new one. */
    public static function issue(string $email): string
    {
        static::revoke($email);

        $code = (string) random_int(100000, 999999);

        AdminPasswordReset::create([
            'email' => $email,
            'token' => static::hash('code', $email . '|' . $code),
            'status' => Status::ENABLE,
            'created_at' => now(),
        ]);

        return $code;
    }

    /** The link token when the code is right, otherwise null. Too many misses burn the code. */
    public static function exchange(string $email, string $code): ?string
    {
        $reset = static::active()->where('email', $email)->latest('id')->first();
        if (!$reset) {
            return null;
        }

        $key = 'admin_reset_attempts_' . $reset->id;
        Cache::add($key, 0, now()->addMinutes(static::MINUTES));
        if (Cache::increment($key) > static::MAX_ATTEMPTS) {
            static::revoke($email);

            return null;
        }

        if (!hash_equals($reset->token, static::hash('code', $email . '|' . $code))) {
            return null;
        }

        $token = Str::random(48);
        // the clock restarts so there is time to type the new password
        $reset->update(['token' => static::hash('link', $token), 'created_at' => now()]);

        return $token;
    }

    public static function find(string $token): ?AdminPasswordReset
    {
        return static::active()->where('token', static::hash('link', $token))->first();
    }

    public static function revoke(string $email): void
    {
        AdminPasswordReset::where('email', $email)->update(['status' => Status::DISABLE]);
    }

    private static function active()
    {
        return AdminPasswordReset::where('status', Status::ENABLE)
            ->where('created_at', '>=', Carbon::now()->subMinutes(static::MINUTES));
    }

    /** 40 characters: the width of the `token` column. */
    private static function hash(string $kind, string $value): string
    {
        return hash_hmac('sha1', $kind . '|' . $value, config('app.key'));
    }
}
