<?php

namespace App\Support;

use App\Lib\Audit;
use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/**
 * Sign-in security for admin users (design 7.16, plan step S54, decision D11).
 *
 * The login stays as it is: a password, and five wrong tries lock the name for a while. On top of that, all of it
 * set on the Security Desk and all off or loose by default:
 *  - password rules: length, mixed case, symbols, how often it must change, how many old ones may not come back;
 *  - sign-out after a time without use, a list of where each user is signed in, and ending one of them;
 *  - two-step sign-in with an authenticator app (TOTP, RFC 6238), off by default, optional, or required for
 *    chosen roles. The key is typed into the app by hand; recovery codes cover a lost phone.
 */
class Security
{
    public const SETTINGS = [
        'security.pw_min' => ['Shortest password allowed', ['required', 'integer', 'min:8', 'max:64'], 'number', '10'],
        'security.pw_mixed' => ['Password needs capital and small letters', ['required', 'in:0,1'], 'boolean', '0'],
        'security.pw_symbols' => ['Password needs a symbol (like # or @)', ['required', 'in:0,1'], 'boolean', '0'],
        'security.pw_expiry_days' => ['Days before a password must be changed (0 = never)', ['required', 'integer', 'min:0', 'max:365'], 'number', '0'],
        'security.pw_history' => ['Old passwords that cannot be used again (0 = off)', ['required', 'integer', 'min:0', 'max:24'], 'number', '0'],
        'security.idle_minutes' => ['Minutes without use before sign-out (0 = server session time)', ['required', 'integer', 'min:0', 'max:1440'], 'number', '0'],
        'security.mfa' => ['Two-step sign-in', ['required', 'in:off,optional,required'], 'text', 'off'],
        'security.mfa_roles' => ['Roles that must use two-step sign-in', ['nullable', 'string', 'max:500'], 'text', ''],
        'attachments.max_mb' => ['Biggest file that can be added to a record, in MB', ['required', 'integer', 'min:1', 'max:100'], 'number', '10'],
    ];

    public const MFA_MODES = [
        'off' => 'Off: password only',
        'optional' => 'Optional: each user may turn it on',
        'required' => 'Required for the roles chosen below',
    ];

    /** Routes a user may still open while a password change or the two-step setup is owed. */
    public const OPEN_ROUTES = [
        'admin.password', 'admin.password.update', 'admin.logout', 'admin.profile',
        'admin.mysecurity.index', 'admin.mysecurity.mfastart', 'admin.mysecurity.mfaconfirm', 'admin.mysecurity.mfacodes',
    ];

    public const END_REASONS = [
        'logout' => 'Signed out', 'idle' => 'No use for too long', 'self' => 'Ended from another device',
        'manager' => 'Ended by a manager', 'password' => 'Password changed', 'blocked' => 'User blocked',
    ];

    public const RECOVERY_CODES = 8;

    public static function setting(string $key)
    {
        $default = self::SETTINGS[$key][3] ?? null;
        if (! Schema::hasTable('settings')) {
            return $default;
        }
        $v = DB::table('settings')->whereNull('deleted_at')->where('key', $key)->value('value');

        return $v === null ? $default : $v;
    }

    /* ------------------------------------------------------------------ passwords */

    /** The rule every screen that sets a password uses (Password::defaults). */
    public static function passwordRule(): Password
    {
        $min = max(8, min(64, (int) self::setting('security.pw_min')));
        $rule = Password::min($min)->max(100)->letters()->numbers();
        if (self::setting('security.pw_mixed') === '1') {
            $rule = $rule->mixedCase();
        }
        if (self::setting('security.pw_symbols') === '1') {
            $rule = $rule->symbols();
        }

        return $rule;
    }

    /** A plain-words line under a password box. */
    public static function passwordHint(): string
    {
        $parts = [__('At least :n characters, with letters and numbers', ['n' => max(8, (int) self::setting('security.pw_min'))])];
        if (self::setting('security.pw_mixed') === '1') {
            $parts[] = __('capital and small letters');
        }
        if (self::setting('security.pw_symbols') === '1') {
            $parts[] = __('a symbol');
        }
        if (($n = (int) self::setting('security.pw_history')) > 0) {
            $parts[] = __('not one of your last :n passwords', ['n' => $n]);
        }

        return implode(', ', $parts) . '.';
    }

    /** Validation rule: the new password is not the current one or one of the last N (security.pw_history). */
    public static function notReused(?Admin $admin): \Closure
    {
        return function (string $attribute, $value, \Closure $fail) use ($admin) {
            $n = (int) self::setting('security.pw_history');
            if (! $admin || $n < 1 || ! is_string($value)) {
                return;
            }
            $hashes = DB::table('admin_password_histories')->where('admin_id', $admin->id)->orderByDesc('id')->limit($n)->pluck('password')
                ->prepend($admin->getOriginal('password'))->filter();
            foreach ($hashes as $hash) {
                if (Hash::check($value, $hash)) {
                    $fail(__('This password was used before. Choose one you have not used in your last :n passwords.', ['n' => $n]));

                    return;
                }
            }
        };
    }

    /** Called when an admin row is saved with a new password: keeps the old hash and the date. */
    public static function passwordChanged(Admin $admin, ?string $oldHash): void
    {
        if (! Schema::hasTable('admin_password_histories')) {
            return;
        }
        if ($oldHash) {
            DB::table('admin_password_histories')->insert(['admin_id' => $admin->id, 'password' => $oldHash, 'created_at' => now()]);
        }
        $keep = DB::table('admin_password_histories')->where('admin_id', $admin->id)->orderByDesc('id')->skip(24)->take(1000)->pluck('id');
        if ($keep->isNotEmpty()) {
            DB::table('admin_password_histories')->whereIn('id', $keep)->delete();
        }
    }

    public static function passwordExpired(Admin $admin): bool
    {
        $days = (int) self::setting('security.pw_expiry_days');
        if ($days < 1) {
            return false;
        }
        $since = $admin->password_changed_at ?? $admin->created_at;

        return $since && \Carbon\Carbon::parse($since)->addDays($days)->isPast();
    }

    /* ------------------------------------------------------------------ two-step sign-in (TOTP) */

    public static function mfaMode(): string
    {
        $m = self::setting('security.mfa');

        return isset(self::MFA_MODES[$m]) ? $m : 'off';
    }

    /** @return int[] role ids for which two-step sign-in is required; empty means every role. */
    public static function mfaRoles(): array
    {
        return array_values(array_filter(array_map('intval', explode(',', (string) self::setting('security.mfa_roles')))));
    }

    public static function mfaRequiredFor(Admin $admin): bool
    {
        if (self::mfaMode() !== 'required') {
            return false;
        }
        $roles = self::mfaRoles();

        return $roles === [] || in_array((int) $admin->role_id, $roles, true);
    }

    public static function mfaRow(int $adminId): ?object
    {
        return DB::table('user_mfa')->where('admin_id', $adminId)->whereNull('deleted_at')->first();
    }

    public static function mfaEnabled(Admin $admin): bool
    {
        return self::mfaMode() !== 'off' && (bool) self::mfaRow($admin->id)?->enabled_at;
    }

    /** Whether the code step comes after the password at sign-in. */
    public static function needsChallenge(Admin $admin): bool
    {
        return self::mfaEnabled($admin);
    }

    /** Whether the user must set up two-step sign-in before using the system. */
    public static function needsSetup(Admin $admin): bool
    {
        return self::mfaRequiredFor($admin) && ! self::mfaRow($admin->id)?->enabled_at;
    }

    public static function newSecret(): string
    {
        return self::base32Encode(random_bytes(20));
    }

    /** The six-digit code for a secret at a 30-second step (RFC 6238 with SHA-1, as authenticator apps use). */
    public static function totp(string $secret, int $step): string
    {
        $key = self::base32Decode($secret);
        $hash = hash_hmac('sha1', pack('J', $step), $key, true);
        $offset = ord($hash[19]) & 0x0f;
        $num = ((ord($hash[$offset]) & 0x7f) << 24) | ((ord($hash[$offset + 1]) & 0xff) << 16)
            | ((ord($hash[$offset + 2]) & 0xff) << 8) | (ord($hash[$offset + 3]) & 0xff);

        return str_pad((string) ($num % 1000000), 6, '0', STR_PAD_LEFT);
    }

    /** The step a code matches (now, or one step either side for a slow clock), or null. */
    public static function matchStep(string $secret, string $code, ?int $after = null, ?int $now = null): ?int
    {
        $code = preg_replace('/\s+/', '', $code);
        if (! preg_match('/^\d{6}$/', $code)) {
            return null;
        }
        $current = intdiv($now ?? time(), 30);
        foreach ([0, -1, 1] as $d) {
            $step = $current + $d;
            if ($after !== null && $step <= $after) {
                continue;   // a code already used, or older than it, does not work again
            }
            if (hash_equals(self::totp($secret, $step), $code)) {
                return $step;
            }
        }

        return null;
    }

    /** The key in groups of four, easier to type into the app. */
    public static function groupKey(string $secret): string
    {
        return trim(chunk_split($secret, 4, ' '));
    }

    public static function otpauthUri(Admin $admin, string $secret): string
    {
        $issuer = rawurlencode((string) (gs('site_name') ?: config('app.name', 'Buying ERP')));
        $label = $issuer . ':' . rawurlencode((string) ($admin->username ?: $admin->email));

        return "otpauth://totp/{$label}?secret={$secret}&issuer={$issuer}&algorithm=SHA1&digits=6&period=30";
    }

    /** @return string[] fresh recovery codes, shown once; the table keeps only their hashes. */
    public static function newRecoveryCodes(): array
    {
        return array_map(fn () => strtoupper(Str::random(5) . '-' . Str::random(5)), range(1, self::RECOVERY_CODES));
    }

    public static function hashCodes(array $codes): string
    {
        return json_encode(array_map(fn ($c) => Hash::make(strtoupper($c)), $codes));
    }

    /** Uses a recovery code: true when it matched (and it is then crossed off). */
    public static function useRecoveryCode(int $adminId, string $code): bool
    {
        $row = self::mfaRow($adminId);
        $code = strtoupper(trim($code));
        if (! $row || ! preg_match('/^[A-Z0-9]{5}-[A-Z0-9]{5}$/', $code)) {
            return false;
        }
        $hashes = json_decode((string) $row->recovery_codes, true) ?: [];
        foreach ($hashes as $i => $hash) {
            if ($hash && Hash::check($code, $hash)) {
                unset($hashes[$i]);
                DB::table('user_mfa')->where('id', $row->id)->update(['recovery_codes' => json_encode(array_values($hashes)), 'updated_at' => now()]);

                return true;
            }
        }

        return false;
    }

    public static function recoveryLeft(int $adminId): int
    {
        return count(json_decode((string) self::mfaRow($adminId)?->recovery_codes, true) ?: []);
    }

    public static function secretOf(object $row): ?string
    {
        try {
            return $row->secret ? Crypt::decryptString($row->secret) : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /** Checks a code for a user with two-step sign-in on; a matching code cannot be used again. */
    public static function verifyCode(int $adminId, string $code): bool
    {
        $row = self::mfaRow($adminId);
        $secret = $row ? self::secretOf($row) : null;
        if (! $secret || ! $row->enabled_at) {
            return false;
        }
        $step = self::matchStep($secret, $code, $row->last_step !== null ? (int) $row->last_step : null);
        if ($step === null) {
            return false;
        }
        DB::table('user_mfa')->where('id', $row->id)->update(['last_step' => $step, 'updated_at' => now()]);

        return true;
    }

    public static function base32Encode(string $bin): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $bits = '';
        foreach (str_split($bin) as $c) {
            $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 5) as $chunk) {
            $out .= $alphabet[bindec(str_pad($chunk, 5, '0'))];
        }

        return $out;
    }

    public static function base32Decode(string $text): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $text = strtoupper(preg_replace('/[\s=]+/', '', $text));
        $bits = '';
        foreach (str_split($text) as $c) {
            $i = strpos($alphabet, $c);
            if ($i === false) {
                return '';
            }
            $bits .= str_pad(decbin($i), 5, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $out .= chr(bindec($byte));
            }
        }

        return $out;
    }

    /* ------------------------------------------------------------------ sign-ins open now */

    /**
     * Runs on every admin page (from RedirectIfNotAdmin). Returns a response that ends the visit, or null.
     * Records this sign-in, ends it when it was ended elsewhere or idle too long, and sends the user to change
     * the password or set up two-step sign-in when that is owed.
     */
    public static function guard(Request $request, Admin $admin)
    {
        if (! Schema::hasTable('admin_sessions')) {
            return null;
        }
        $session = $request->session();
        $now = now();
        $key = $session->get('admin_sess_key');
        $row = $key ? DB::table('admin_sessions')->where('session_key', $key)->first() : null;

        if ($row && ((int) $row->admin_id !== (int) $admin->id)) {
            $row = null;   // signed in as someone else in the same browser (staff "login as")
            $key = null;
        }

        if ($row && $row->ended_at) {
            return self::signOut($request, __('You were signed out: :why.', ['why' => __(self::END_REASONS[$row->end_reason ?? ''] ?? 'Signed out')]));
        }

        $idle = (int) self::setting('security.idle_minutes');
        $seen = (int) $session->get('admin_seen_at', 0);
        if ($row && $idle > 0 && $seen > 0 && $now->timestamp - $seen > $idle * 60) {
            self::endSessions([$row->id], 'idle', null);

            return self::signOut($request, __('You were signed out after :n minutes without use. Please sign in again.', ['n' => $idle]));
        }

        if (! $row) {
            $key = Str::random(40);
            $session->put('admin_sess_key', $key);
            DB::table('admin_sessions')->insert([
                'admin_id' => $admin->id, 'session_key' => $key, 'ip' => $request->ip(),
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 255), 'started_at' => $now, 'last_seen_at' => $now,
            ]);
            DB::table('admins')->where('id', $admin->id)->update(['last_login_at' => $now]);   // a new sign-in on this browser
        } elseif (! $row->last_seen_at || $now->diffInSeconds($row->last_seen_at, true) >= 60 || $row->ip !== $request->ip()) {
            DB::table('admin_sessions')->where('id', $row->id)->update(['last_seen_at' => $now, 'ip' => $request->ip()]);
        }
        $session->put('admin_seen_at', $now->timestamp);

        $route = $request->route()?->getName();
        if (in_array($route, self::OPEN_ROUTES, true) || session()->has(\App\Http\Controllers\Admin\Auth\StaffController::VIEWING)) {
            return null;
        }
        if (self::passwordExpired($admin)) {
            return redirect()->route('admin.password')->withNotify([['warning', __('Your password is older than :n days. Please choose a new one to go on.', ['n' => (int) self::setting('security.pw_expiry_days')])]]);
        }
        if (self::needsSetup($admin)) {
            return redirect()->route('admin.mysecurity.index')->withNotify([['warning', __('Two-step sign-in is required for your role. Please set it up to go on.')]]);
        }

        return null;
    }

    /** Marks this browser's sign-in as ended (called on sign-out). */
    public static function endCurrent(Request $request, string $reason = 'logout'): void
    {
        $key = $request->hasSession() ? $request->session()->get('admin_sess_key') : null;
        if ($key && Schema::hasTable('admin_sessions')) {
            DB::table('admin_sessions')->where('session_key', $key)->whereNull('ended_at')->update(['ended_at' => now(), 'end_reason' => $reason]);
        }
    }

    /** Ends sign-ins by id; each ends on that browser's next click. */
    public static function endSessions(array $ids, string $reason, ?int $by): int
    {
        return DB::table('admin_sessions')->whereIn('id', $ids)->whereNull('ended_at')
            ->update(['ended_at' => now(), 'ended_by' => $by, 'end_reason' => $reason]);
    }

    /** Sign-ins counted as open: not ended, and used within the server's session time. */
    public static function openSessions()
    {
        return DB::table('admin_sessions')->whereNull('ended_at')
            ->where('last_seen_at', '>=', now()->subMinutes(max(1, (int) config('session.lifetime', 120))));
    }

    public static function browser(?string $agent): string
    {
        $a = (string) $agent;
        $browser = match (true) {
            str_contains($a, 'Edg/') => 'Edge', str_contains($a, 'OPR/') => 'Opera', str_contains($a, 'Chrome/') => 'Chrome',
            str_contains($a, 'Firefox/') => 'Firefox', str_contains($a, 'Safari/') => 'Safari', default => __('Other browser'),
        };
        $os = match (true) {
            str_contains($a, 'Android') => 'Android', str_contains($a, 'iPhone') || str_contains($a, 'iPad') => 'iOS',
            str_contains($a, 'Windows') => 'Windows', str_contains($a, 'Mac OS') => 'macOS', str_contains($a, 'Linux') => 'Linux',
            default => __('other system'),
        };

        return $browser . ' · ' . $os;
    }

    private static function signOut(Request $request, string $message)
    {
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->withNotify([['warning', $message]]);
    }

    /** One audit row for a plain table row (a sign-in ended, two-step turned on or off). Never holds a secret. */
    public static function audit(string $table, int $id, string $event, ?array $values): void
    {
        $model = new class extends \Illuminate\Database\Eloquent\Model {};
        $model = $model->setTable($table)->newFromBuilder(['id' => $id])->setTable($table);
        Audit::record($event, $model, null, $values);
    }

    /** Saves this module's settings (Security Desk), one audit row per change. */
    public static function saveSettings(array $values, string $group = 'security'): void
    {
        foreach ($values as $key => $value) {
            $value = (string) $value;
            $row = DB::table('settings')->where('key', $key)->first();
            if ($row && (string) $row->value === $value && ! $row->deleted_at) {
                continue;
            }
            $before = $row?->value;
            if ($row) {
                DB::table('settings')->where('id', $row->id)->update(['value' => $value, 'deleted_at' => null, 'edit_id' => auth('admin')->id(), 'updated_at' => now()]);
            } else {
                $id = DB::table('settings')->insertGetId(['key' => $key, 'group' => explode('.', $key)[0], 'value' => $value, 'type' => 'text',
                    'status' => 'Active', 'entry_id' => auth('admin')->id(), 'created_at' => now(), 'updated_at' => now()]);
                $row = DB::table('settings')->where('id', $id)->first();
            }
            $model = new class extends \Illuminate\Database\Eloquent\Model {};
            $model = $model->setTable('settings')->newFromBuilder((array) $row)->setTable('settings');
            Audit::record('updated', $model, ['key' => $key, 'value' => $before], ['key' => $key, 'value' => $value]);
        }
    }
}
