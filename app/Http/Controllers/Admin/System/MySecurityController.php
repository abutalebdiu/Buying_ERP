<?php

namespace App\Http\Controllers\Admin\System;

use App\Http\Controllers\Controller;
use App\Support\Security;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/**
 * My Security (design 7.16), for every signed-in user and only about themselves: password status, two-step
 * sign-in with an authenticator app, recovery codes, where they are signed in, and their recent sign-ins.
 */
class MySecurityController extends Controller
{
    private const SETUP = 'mfa_setup_secret';

    public function index()
    {
        $admin = auth('admin')->user();
        $row = Security::mfaRow((int) $admin->id);
        $enabled = (bool) $row?->enabled_at;
        $pending = ! $enabled && session()->has(self::SETUP) ? (string) session(self::SETUP) : null;
        $days = (int) Security::setting('security.pw_expiry_days');
        $changed = $admin->password_changed_at ?? $admin->created_at;
        $sessions = DB::table('admin_sessions')->where('admin_id', $admin->id)
            ->where(fn ($q) => $q->whereNull('ended_at')->orWhere('ended_at', '>=', now()->subDays(7)))
            ->orderByRaw('ended_at is not null')->orderByDesc('last_seen_at')->limit(20)->get();
        $openIds = Security::openSessions()->where('admin_id', $admin->id)->pluck('id')->all();
        $logins = DB::table('login_logs')->where('guard', 'admin')
            ->where(fn ($q) => $q->where('user_id', $admin->id)->orWhere(fn ($w) => $w->whereNull('user_id')->where('username', $admin->username)))
            ->orderByDesc('id')->limit(20)->get();

        return view('admin.security.mine', [
            'admin' => $admin, 'enabled' => $enabled, 'row' => $row, 'pending' => $pending,
            'mode' => Security::mfaMode(), 'required' => Security::mfaRequiredFor($admin),
            'codes' => session('mfa_codes'), 'codesLeft' => $enabled ? Security::recoveryLeft((int) $admin->id) : 0,
            'changed' => $changed, 'expiresOn' => $days > 0 && $changed ? \Carbon\Carbon::parse($changed)->addDays($days) : null,
            'sessions' => $sessions, 'openIds' => $openIds, 'current' => session('admin_sess_key'), 'logins' => $logins,
        ]);
    }

    /** Starts the set-up: a new key, kept in this browser's session until a code from the app confirms it. */
    public function start()
    {
        if (Security::mfaMode() === 'off') {
            return back()->withNotify([['error', __('Two-step sign-in is turned off on the Security Desk.')]]);
        }
        if (Security::mfaRow((int) auth('admin')->id())?->enabled_at) {
            return back()->withNotify([['error', __('Two-step sign-in is already on.')]]);
        }
        session([self::SETUP => Security::newSecret()]);

        return to_route('admin.mysecurity.index')->withNotify([['info', __('Add the key to your authenticator app, then type the 6-digit code it shows.')]]);
    }

    /** Confirms the set-up with a code from the app and shows the recovery codes once. */
    public function confirm(Request $request)
    {
        $request->validate(['code' => ['required', 'string', 'regex:/^\s*\d{3}\s?\d{3}\s*$/']],
            ['code.regex' => __('Type the 6-digit code from your app.')], ['code' => __('Code')]);
        $admin = auth('admin')->user();
        $secret = (string) session(self::SETUP);
        if ($secret === '') {
            return to_route('admin.mysecurity.index')->withNotify([['error', __('Start the set-up again.')]]);
        }
        if ($this->tooMany($admin->id)) {
            return back()->withErrors(['code' => __('Too many wrong codes. Please wait a few minutes.')]);
        }
        $step = Security::matchStep($secret, (string) $request->input('code'));
        if ($step === null) {
            RateLimiter::hit('mfa-setup|' . $admin->id, 900);

            return back()->withErrors(['code' => __('That code is not right. Check that the phone\'s clock is correct and try the newest code.')]);
        }
        RateLimiter::clear('mfa-setup|' . $admin->id);

        $codes = Security::newRecoveryCodes();
        $values = ['secret' => Crypt::encryptString($secret), 'enabled_at' => now(), 'recovery_codes' => Security::hashCodes($codes),
            'last_step' => $step, 'status' => 'Active', 'deleted_at' => null, 'deleted_id' => null, 'updated_at' => now()];
        $existing = DB::table('user_mfa')->where('admin_id', $admin->id)->first();
        if ($existing) {
            DB::table('user_mfa')->where('id', $existing->id)->update($values + ['edit_id' => $admin->id]);
            $id = $existing->id;
        } else {
            $id = DB::table('user_mfa')->insertGetId($values + ['admin_id' => $admin->id, 'entry_id' => $admin->id, 'created_at' => now()]);
        }
        session()->forget(self::SETUP);
        Security::audit('user_mfa', (int) $id, 'turned on', ['admin_id' => $admin->id, 'two_step' => 'on']);

        return to_route('admin.mysecurity.index')->with('mfa_codes', $codes)
            ->withNotify([['success', __('Two-step sign-in is on. Keep the recovery codes somewhere safe.')]]);
    }

    /** New recovery codes (the old ones stop working); needs a code from the app. */
    public function codes(Request $request)
    {
        $request->validate(['code' => ['required', 'string', 'max:12']], [], ['code' => __('Code')]);
        $admin = auth('admin')->user();
        if ($this->tooMany($admin->id)) {
            return back()->withErrors(['code' => __('Too many wrong codes. Please wait a few minutes.')]);
        }
        if (! Security::verifyCode((int) $admin->id, (string) $request->input('code'))) {
            RateLimiter::hit('mfa-setup|' . $admin->id, 900);

            return back()->withErrors(['code' => __('That code is not right.')]);
        }
        $codes = Security::newRecoveryCodes();
        $row = Security::mfaRow((int) $admin->id);
        DB::table('user_mfa')->where('id', $row->id)->update(['recovery_codes' => Security::hashCodes($codes), 'edit_id' => $admin->id, 'updated_at' => now()]);
        Security::audit('user_mfa', (int) $row->id, 'new recovery codes', ['admin_id' => $admin->id]);

        return to_route('admin.mysecurity.index')->with('mfa_codes', $codes)->withNotify([['success', __('New recovery codes made. The old ones no longer work.')]]);
    }

    /** Turns two-step sign-in off; needs the password, and is refused when it is required for the user's role. */
    public function off(Request $request)
    {
        $request->validate(['password' => ['required', 'string', 'max:100']], [], ['password' => __('Password')]);
        $admin = auth('admin')->user();
        if (Security::mfaRequiredFor($admin)) {
            return back()->withNotify([['error', __('Two-step sign-in is required for your role, so it cannot be turned off.')]]);
        }
        if ($this->tooMany($admin->id)) {
            return back()->withErrors(['password' => __('Too many tries. Please wait a few minutes.')]);
        }
        if (! Hash::check((string) $request->input('password'), $admin->password)) {
            RateLimiter::hit('mfa-setup|' . $admin->id, 900);

            return back()->withErrors(['password' => __('The password is not right.')]);
        }
        $row = Security::mfaRow((int) $admin->id);
        if ($row) {
            DB::table('user_mfa')->where('id', $row->id)->update(['deleted_at' => now(), 'deleted_id' => $admin->id, 'updated_at' => now()]);
            Security::audit('user_mfa', (int) $row->id, 'turned off', ['admin_id' => $admin->id, 'two_step' => 'off']);
        }

        return to_route('admin.mysecurity.index')->withNotify([['success', __('Two-step sign-in is off.')]]);
    }

    /** Ends one of my other sign-ins. */
    public function endSession(int $session)
    {
        $row = DB::table('admin_sessions')->where('id', $session)->where('admin_id', auth('admin')->id())->whereNull('ended_at')->first();
        abort_unless($row, 404);
        if ($row->session_key === session('admin_sess_key')) {
            return back()->withNotify([['error', __('This is the browser you are using. Use Sign Out instead.')]]);
        }
        Security::endSessions([$row->id], 'self', (int) auth('admin')->id());

        return back()->withNotify([['success', __('That sign-in was ended.')]]);
    }

    /** Ends all my sign-ins except this browser. */
    public function endOthers()
    {
        $ids = DB::table('admin_sessions')->where('admin_id', auth('admin')->id())->whereNull('ended_at')
            ->where('session_key', '!=', (string) session('admin_sess_key'))->pluck('id')->all();
        $n = $ids ? Security::endSessions($ids, 'self', (int) auth('admin')->id()) : 0;

        return back()->withNotify([['success', __('Signed out of :n other place(s).', ['n' => $n])]]);
    }

    private function tooMany(int $id): bool
    {
        return RateLimiter::tooManyAttempts('mfa-setup|' . $id, 5);
    }
}
