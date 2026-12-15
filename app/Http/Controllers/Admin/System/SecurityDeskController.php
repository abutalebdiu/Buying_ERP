<?php

namespace App\Http\Controllers\Admin\System;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Support\Security;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * The Security Desk (design 7.16): password rules, sign-out after no use, two-step sign-in (off, optional or
 * required for chosen roles), who is signed in where, recent failed sign-ins, and ending a user's sign-ins or
 * resetting their two-step sign-in when a phone is lost. Every change goes to the audit log.
 */
class SecurityDeskController extends Controller
{
    public function desk()
    {
        $settings = collect(Security::SETTINGS)->mapWithKeys(fn ($v, $k) => [$k => Security::setting($k)])->all();
        $roles = DB::table('roles')->orderBy('name')->pluck('name', 'id');
        $open = Security::openSessions()->get(['admin_id', 'id']);
        $openBy = $open->groupBy('admin_id')->map->count();
        $mfa = DB::table('user_mfa')->whereNull('deleted_at')->whereNotNull('enabled_at')->get(['admin_id', 'enabled_at', 'recovery_codes'])->keyBy('admin_id');

        $users = Admin::query()->with('role:id,name')->orderBy('name')->get()->map(function ($a) use ($openBy, $mfa) {
            $m = $mfa[$a->id] ?? null;
            $a->mfa_on = (bool) $m;
            $a->mfa_since = $m?->enabled_at;
            $a->codes_left = $m ? count(json_decode((string) $m->recovery_codes, true) ?: []) : 0;
            $a->mfa_required = Security::mfaRequiredFor($a);
            $a->open_n = (int) ($openBy[$a->id] ?? 0);
            $a->pw_expired = Security::passwordExpired($a);

            return $a;
        });

        $sessions = Security::openSessions()->join('admins as a', 'a.id', '=', 'admin_sessions.admin_id')
            ->orderByDesc('admin_sessions.last_seen_at')->limit(100)
            ->get(['admin_sessions.*', 'a.name', 'a.username']);
        $current = session('admin_sess_key');

        $since = now()->subDays(7);
        $failures = DB::table('login_logs')->whereIn('event', ['failed', 'locked out', 'code failed', 'recovery code used'])
            ->where('created_at', '>=', $since)->orderByDesc('id')->limit(50)->get();
        $failCount = DB::table('login_logs')->whereIn('event', ['failed', 'locked out', 'code failed'])->where('created_at', '>=', $since)->count();

        return view('admin.security.desk', compact('settings', 'roles', 'users', 'sessions', 'current', 'failures', 'failCount'));
    }

    public function settings(Request $request)
    {
        $rules = [];
        $names = [];
        foreach (Security::SETTINGS as $key => [$label, $r]) {
            $f = str_replace('.', '_', $key);
            $rules[$f] = $r;
            $names[$f] = __($label);
        }
        $rules['security_mfa_roles'] = ['nullable', 'array', 'max:50'];
        $rules['security_mfa_roles.*'] = ['integer', Rule::exists('roles', 'id')];
        // A form opened before the file-size limit was added has no such field: keep the saved limit.
        $request->mergeIfMissing(['attachments_max_mb' => DB::table('settings')->where('key', 'attachments.max_mb')->whereNull('deleted_at')->value('value') ?? '10']);
        $data = $request->validate($rules, [], $names);

        $values = [];
        foreach (array_keys(Security::SETTINGS) as $key) {
            $f = str_replace('.', '_', $key);
            $values[$key] = $key === 'security.mfa_roles'
                ? implode(',', array_unique(array_map('intval', $data[$f] ?? [])))
                : (string) $data[$f];
        }
        Security::saveSettings($values);

        $notify = [['success', __('Security settings saved.')]];
        if ($values['security.mfa'] === 'required') {
            $notify[] = ['info', __('Users who must use two-step sign-in and have not set it up are asked to do so on their next click.')];
        }

        return to_route('admin.security.desk')->withNotify($notify);
    }

    /** Ends one sign-in; that browser is signed out on its next click. */
    public function endSession(int $session)
    {
        $row = DB::table('admin_sessions')->where('id', $session)->whereNull('ended_at')->first();
        if (! $row) {
            return back()->withNotify([['error', __('This sign-in has already ended.')]]);
        }
        if ($row->session_key === session('admin_sess_key')) {
            return back()->withNotify([['error', __('This is your own sign-in here. Use Sign Out instead.')]]);
        }
        if ((int) $row->admin_id === 1 && (int) auth('admin')->id() !== 1) {
            return back()->withNotify([['error', __('Only the main admin can end the main admin\'s sign-ins.')]]);
        }
        Security::endSessions([$row->id], 'manager', (int) auth('admin')->id());
        Security::audit('admin_sessions', (int) $row->id, 'ended', ['admin_id' => $row->admin_id, 'ip' => $row->ip, 'reason' => 'manager']);

        return back()->withNotify([['success', __('The sign-in was ended. That browser is signed out on its next click.')]]);
    }

    /** Ends every sign-in of one user (for a lost laptop, or someone leaving). */
    public function signOut(Admin $admin)
    {
        if ((int) $admin->id === (int) auth('admin')->id()) {
            return back()->withNotify([['error', __('To end your own other sign-ins, use My Security.')]]);
        }
        if ((int) $admin->id === 1 && (int) auth('admin')->id() !== 1) {
            return back()->withNotify([['error', __('Only the main admin can end the main admin\'s sign-ins.')]]);
        }
        $ids = DB::table('admin_sessions')->where('admin_id', $admin->id)->whereNull('ended_at')->pluck('id')->all();
        $n = $ids ? Security::endSessions($ids, 'manager', (int) auth('admin')->id()) : 0;
        Security::audit('admins', (int) $admin->id, 'signed out', ['sessions' => $n]);

        return back()->withNotify([['success', __(':name was signed out of :n place(s).', ['name' => $admin->name, 'n' => $n])]]);
    }

    /** Turns off a user's two-step sign-in (a lost phone). They set it up again; if it is required, on their next click. */
    public function mfaReset(Admin $admin)
    {
        $me = (int) auth('admin')->id();
        if ((int) $admin->id === $me) {
            return back()->withNotify([['error', __('You cannot reset your own two-step sign-in here. Use My Security.')]]);
        }
        if ((int) $admin->id === 1 && $me !== 1) {
            return back()->withNotify([['error', __('Only the main admin can reset the main admin\'s two-step sign-in.')]]);
        }
        $row = Security::mfaRow((int) $admin->id);
        if (! $row) {
            return back()->withNotify([['error', __(':name does not use two-step sign-in.', ['name' => $admin->name])]]);
        }
        DB::table('user_mfa')->where('id', $row->id)->update(['deleted_at' => now(), 'deleted_id' => $me, 'updated_at' => now()]);
        Security::audit('user_mfa', (int) $row->id, 'reset', ['admin_id' => $admin->id, 'two_step' => 'off']);

        return back()->withNotify([['success', __('Two-step sign-in was reset for :name.', ['name' => $admin->name])]]);
    }
}
