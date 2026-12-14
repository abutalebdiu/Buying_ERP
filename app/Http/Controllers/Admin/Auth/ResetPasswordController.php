<?php

namespace App\Http\Controllers\Admin\Auth;

use App\Http\Controllers\Controller;
use App\Lib\AdminPasswordCode;
use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ResetPasswordController extends Controller
{
    public function __construct()
    {
        $this->middleware('admin.guest');
    }

    public function showResetForm($token)
    {
        $reset = AdminPasswordCode::find($token);

        if (!$reset) {
            return $this->expired();
        }
        $email = $reset->email;
        return view('admin.auth.passwords.reset', compact('email', 'token'));
    }

    public function reset(Request $request)
    {
        $request->validate([
            'token' => 'required|string',
            'password' => ['required', 'string', 'confirmed', \Illuminate\Validation\Rules\Password::defaults()],
        ]);

        // The account comes from the stored request, never from the form.
        $reset = AdminPasswordCode::find($request->token);
        $admin = $reset ? Admin::where('email', $reset->email)->first() : null;
        if (!$admin) {
            return $this->expired();
        }
        // Not one of the last passwords, when the Security Desk says so (design 7.16).
        $request->validate(['password' => [\App\Support\Security::notReused($admin)]]);

        $admin->password = Hash::make($request->password);
        $admin->remember_token = Str::random(60); // signs out "keep me signed in" sessions
        $admin->save();

        AdminPasswordCode::revoke($admin->email);
        session()->forget('pass_res_mail');

        $browser = osBrowser();
        notify([
            'email' => $admin->email,
            'fullname' => $admin->name,
            'username' => $admin->username,
        ], 'PASS_RESET_DONE', [
            'operating_system' => $browser['os_platform'],
            'browser' => $browser['browser'],
            'ip' => $request->ip(),
            'time' => now()->format('d M Y, h:i A'),
        ], ['email'], false);
        session()->forget('mail_error');

        $notify[] = ['success', 'Password changed successfully'];
        return to_route('admin.login')->withNotify($notify);
    }

    private function expired()
    {
        $notify[] = ['error', 'This reset request is invalid or has expired. Please start again.'];
        return to_route('admin.password.reset')->withNotify($notify);
    }
}
