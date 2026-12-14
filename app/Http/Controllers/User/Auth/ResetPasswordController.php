<?php

namespace App\Http\Controllers\User\Auth;

use App\Models\User;
use App\Lib\UserPasswordCode;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class ResetPasswordController extends Controller
{
    public function __construct()
    {
        $this->middleware('guest');
    }


    public function showResetForm(Request $request, $token = null)
    {
        $reset = UserPasswordCode::find($token);
        if (!$reset) {
            $notify[] = ['error', 'This reset link is invalid or has expired.'];
            return to_route('user.password.request')->withNotify($notify);
        }

        $email = $reset->email;
        return view('user.auth.passwords.reset',compact('token','email'));
    }

    public function reset(Request $request)
    {
        $request->validate($this->rules());

        // The account comes from the stored row the link token belongs to, not from the form.
        $reset = UserPasswordCode::find($request->token);
        if (!$reset) {
            $notify[] = ['error', 'This reset link is invalid or has expired.'];
            return to_route('user.password.request')->withNotify($notify);
        }

        $user = User::where('email', $reset->email)->first();
        if (!$user) {
            UserPasswordCode::revoke($reset->email);
            $notify[] = ['error', 'This reset link is invalid or has expired.'];
            return to_route('user.password.request')->withNotify($notify);
        }

        $user->password = Hash::make($request->password);
        $user->remember_token = Str::random(60);   // ends any "remember me" session
        $user->save();

        // Single use: the link must not work a second time.
        UserPasswordCode::revoke($reset->email);

        $userIpInfo = getIpInfo();
        $userBrowser = osBrowser();
        notify($user, 'PASS_RESET_DONE', [
            'operating_system' => @$userBrowser['os_platform'],
            'browser' => @$userBrowser['browser'],
            'ip' => @$userIpInfo['ip'],
            'time' => @$userIpInfo['time']
        ],['email']);


        $notify[] = ['success', 'Password changed successfully'];
        return to_route('user.login')->withNotify($notify);
    }


    protected function rules()
    {
        $passwordValidation = Password::min(6);
        if (gs('secure_password')) {
            $passwordValidation = $passwordValidation->mixedCase()->numbers()->symbols()->uncompromised();
        }
        return [
            'token' => 'required',
            'password' => ['required','confirmed',$passwordValidation],
        ];
    }
}
