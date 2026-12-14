<?php

namespace App\Http\Controllers\Admin\Auth;

use Illuminate\Http\Request;
use Illuminate\Auth\Events\Lockout;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use App\Providers\RouteServiceProvider;
use Illuminate\Support\Facades\RateLimiter;
use App\Http\Requests\Auth\AdminLoginRequest;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{

    public function __construct()
    {
        $this->middleware('admin.guest')->except('logout');

        // $this->username = $this->findUsername();

    }

    public function showLogin()
    {
        return view('admin.auth.login');
    }

    public function Login(AdminLoginRequest $request)
    {
        // Two-step sign-in, when this user has it on: the password was right, the code comes next.
        if ($admin = $request->twoStepUser()) {
            $request->session()->regenerate();
            $request->session()->put('mfa_pending', ['id' => $admin->id, 'remember' => $request->boolean('remember'), 'at' => time()]);

            return to_route('admin.mfa.challenge');
        }

        $request->authenticate();
        $request->session()->regenerate();
        $request->session()->forget('admin_pw_' . auth('admin')->id());
        return redirect()->intended(RouteServiceProvider::ADMIN_DASHBOARD);
    //     $this->ensureIsNotRateLimited();


    //    if (Auth::guard('admin')->attempt($request->only('username', 'password'))) {
    //     dd('login success');
    }


        // $request->authenticate();
        // $request->session()->regenerate();
        // return redirect()->intended(RouteServiceProvider::ADMIN_DASHBOARD);
    // }

    // public function findUsername()
    // {
    //     $login = request()->input('username');

    //     $fieldType = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
    //     request()->merge([$fieldType => $login]);
    //     return $fieldType;
    // }

    // public function username()
    // {
    //     return $this->username;
    // }


    /** The code step of two-step sign-in. */
    public function challenge(Request $request)
    {
        $pending = $this->pending($request);
        if (! $pending) {
            return to_route('admin.login');
        }

        return view('admin.auth.mfa', ['admin' => \App\Models\Admin::find($pending['id'])]);
    }

    public function verify(Request $request)
    {
        $pending = $this->pending($request);
        $admin = $pending ? \App\Models\Admin::find($pending['id']) : null;
        if (! $admin) {
            return to_route('admin.login')->withNotify([['warning', __('Please sign in again.')]]);
        }
        $request->validate(['code' => ['required', 'string', 'max:20']], [], ['code' => __('Code')]);

        // Five wrong codes and this sign-in starts again, with a wait before the next try.
        $key = 'mfa|' . $admin->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $request->session()->forget('mfa_pending');
            $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);

            return to_route('admin.login')->withNotify([['error', __('Too many wrong codes. Try again in :n minutes.', ['n' => $minutes])]]);
        }

        $code = trim((string) $request->input('code'));
        $ok = str_contains($code, '-')
            ? \App\Support\Security::useRecoveryCode($admin->id, $code)
            : \App\Support\Security::verifyCode($admin->id, $code);
        if (! $ok) {
            RateLimiter::hit($key, 900);
            \App\Lib\Audit::login('code failed', 'admin', $admin);

            throw ValidationException::withMessages(['code' => __('That code is not right, or it was already used. Enter the newest code from the app.')]);
        }
        RateLimiter::clear($key);
        if (str_contains($code, '-')) {
            \App\Lib\Audit::login('recovery code used', 'admin', $admin);
        }

        $request->session()->forget('mfa_pending');
        Auth::guard('admin')->login($admin, (bool) $pending['remember']);
        $request->session()->regenerate();
        $request->session()->forget('admin_pw_' . $admin->id);

        return redirect()->intended(RouteServiceProvider::ADMIN_DASHBOARD);
    }

    /** A password step from the last ten minutes, or null. */
    private function pending(Request $request): ?array
    {
        $p = $request->session()->get('mfa_pending');
        if (! is_array($p) || time() - (int) ($p['at'] ?? 0) > 600) {
            $request->session()->forget('mfa_pending');

            return null;
        }

        return $p;
    }

    public function logout(Request $request){
        \App\Support\Security::endCurrent($request, 'logout');
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $notify[] = ['success', 'You have been logged out.'];
        return to_route('home')->withNotify($notify);
    }
}
