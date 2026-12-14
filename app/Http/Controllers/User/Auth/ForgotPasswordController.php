<?php

namespace App\Http\Controllers\User\Auth;

use App\Models\User;
use App\Lib\UserPasswordCode;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class ForgotPasswordController extends Controller
{
    public function __construct()
    {
        $this->middleware('guest');
    }

    public function showLinkRequestForm()
    {
        return view('user.auth.passwords.email');
    }


    public function sendResetCodeEmail(Request $request)
    {
        $request->validate([
            'value'=>'required'
        ]);

        if(!verifyCaptcha()){
            $notify[] = ['error','Invalid captcha provided'];
            return back()->withNotify($notify);
        }

        // `users` has no `username` column — only an email or a mobile number can find an account.
        $typed = trim((string) $request->value);
        $user  = filter_var($typed, FILTER_VALIDATE_EMAIL)
            ? User::where('email', $typed)->first()
            : User::where('mobile', $typed)->first();

        // The reply is the same whether or not the account exists, so this form
        // cannot be used to find out who is registered.
        // password_resets.email is varchar(40); a longer address cannot be stored, so it gets no code
        // (the reply is unchanged) rather than a server error. Widen the column to lift this.
        $canReset = $user && $user->email && mb_strlen($user->email) <= 40;

        if ($canReset) {
            $code = UserPasswordCode::issue($user->email);

            $userIpInfo = getIpInfo();
            $userBrowserInfo = osBrowser();
            notify($user, 'PASS_RESET_CODE', [
                'code' => $code,
                'operating_system' => @$userBrowserInfo['os_platform'],
                'browser' => @$userBrowserInfo['browser'],
                'ip' => @$userIpInfo['ip'],
                'time' => @$userIpInfo['time']
            ],['email']);
        }

        session()->put('pass_res_mail', $canReset ? $user->email : $typed);
        $notify[] = ['success', 'If an account matches, a reset code has been sent to its email address.'];
        return to_route('user.password.code.verify')->withNotify($notify);
    }


    public function codeVerify(){

        $email = session()->get('pass_res_mail');
        if (!$email) {
            $notify[] = ['error','Oops! session expired'];
            return to_route('user.password.request')->withNotify($notify);
        }
        return view('user.auth.passwords.code_verify',compact('email'));
    }

    public function verifyCode(Request $request)
    {
        $request->validate(['code' => 'required']);

        // The address comes from the session this visitor started with, never from the form.
        $email = session('pass_res_mail');
        if (!$email) {
            $notify[] = ['error','Oops! session expired'];
            return to_route('user.password.request')->withNotify($notify);
        }

        $token = UserPasswordCode::exchange($email, str_replace(' ', '', (string) $request->code));
        if (!$token) {
            $notify[] = ['error', 'The verification code is wrong or has expired. Request a new one if it keeps failing.'];
            return to_route('user.password.code.verify')->withNotify($notify);
        }

        $notify[] = ['success', 'You can change your password.'];
        return to_route('user.password.reset', $token)->withNotify($notify);
    }

}
