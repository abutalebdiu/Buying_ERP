<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets a signed-in customer or supplier into the portal.
 *
 * This used to require `$user->ev` and `$user->sv` — email- and SMS-verified
 * flags from the Viser template this project was built from. Neither column
 * exists on `users` here, so both read as null for every account and the guard
 * bounced everyone to user.authorization, which itself threw. The portal was a
 * redirect loop into a 500.
 *
 * Accounts in this system are created by admin staff, not by self-registration,
 * so there is nothing to verify. What matters is whether the account is active
 * and not banned — `status`, which is a real column.
 */
class CheckStatus
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return to_route('user.login');
        }

        $user = Auth::user();

        if (! $user->status || ! \App\Support\Portal::mayEnter($user)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $notify[] = ['error', ! \App\Support\Portal::mayEnter($user) ? 'Your portal access is not turned on. Please contact us.' : ($user->ban_reason
                ? 'Your account has been disabled: '.$user->ban_reason
                : 'Your account has been disabled. Please contact us.')];

            return to_route('user.login')->withNotify($notify);
        }

        return $next($request);
    }
}
