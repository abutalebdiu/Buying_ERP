<?php

namespace App\Http\Controllers\Admin\Auth;

use App\Constants\Status;
use App\Http\Controllers\Controller;
use App\Lib\AdminPasswordCode;
use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class ForgotPasswordController extends Controller
{
    public function __construct()
    {
        $this->middleware('admin.guest');
    }

    public function showLinkRequestForm()
    {
        return view('admin.auth.passwords.email');
    }

    public function sendResetCodeEmail(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        if (!verifyCaptcha()) {
            $notify[] = ['error', 'Invalid captcha provided'];
            return back()->withNotify($notify);
        }

        $email = strtolower(trim($request->email));

        $throttle = 'admin_reset_mail|' . $email . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($throttle, 3)) {
            return back()->withInput()->withErrors([
                'email' => 'Too many requests. Please try again in ' . ceil(RateLimiter::availableIn($throttle) / 60) . ' minute(s).',
            ]);
        }
        RateLimiter::hit($throttle, 600);

        // The answer is the same whether or not the address belongs to anyone.
        $admin = Admin::where('email', $email)->where('status', Status::ENABLE)->first();
        if ($admin) {
            $code = AdminPasswordCode::issue($admin->email);
            $browser = osBrowser();

            notify([
                'email' => $admin->email,
                'fullname' => $admin->name,
                'username' => $admin->username,
            ], 'PASS_RESET_CODE', [
                'code' => $code,
                'minutes' => AdminPasswordCode::MINUTES,
                'operating_system' => $browser['os_platform'],
                'browser' => $browser['browser'],
                'ip' => $request->ip(),
                'time' => now()->format('d M Y, h:i A'),
            ], ['email'], false);

            if (session()->has('mail_error')) {
                // the reason is in the admin notifications; a visitor does not get SMTP details
                session()->forget('mail_error');
                AdminPasswordCode::revoke($admin->email);

                return back()->withInput()->withErrors([
                    'email' => 'We could not send the email right now. Please contact your administrator.',
                ]);
            }
        }

        session()->put('pass_res_mail', $email);

        $notify[] = ['success', 'If an admin account uses this email, a code has been sent to it.'];
        return to_route('admin.password.code.verify')->withNotify($notify);
    }

    public function codeVerify()
    {
        $email = session()->get('pass_res_mail');
        if (!$email) {
            $notify[] = ['error', 'Oops! session expired'];
            return to_route('admin.password.reset')->withNotify($notify);
        }

        // Webmail button only for mailboxes on the company's own mail domain.
        $domain = substr(strrchr($email, '@'), 1);
        $webmail = $domain && str_ends_with(strtolower((string) gs('email_from')), '@' . $domain)
            ? 'https://webmail.' . $domain
            : null;

        return view('admin.auth.passwords.code_verify', compact('email', 'webmail'));
    }

    public function verifyCode(Request $request)
    {
        $request->validate(['code' => 'required|string|max:20']);

        $email = session()->get('pass_res_mail');
        if (!$email) {
            $notify[] = ['error', 'Oops! session expired'];
            return to_route('admin.password.reset')->withNotify($notify);
        }

        $token = AdminPasswordCode::exchange($email, preg_replace('/\D/', '', $request->code));
        if (!$token) {
            return back()->withErrors(['code' => 'The code is wrong or has expired. Request a new one if needed.']);
        }

        $notify[] = ['success', 'You can change your password.'];
        return to_route('admin.password.reset.form', $token)->withNotify($notify);
    }
}
