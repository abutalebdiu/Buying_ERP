<?php

namespace App\Http\Middleware;

use App\Support\Portal;
use Closure;
use Illuminate\Http\Request;

/** Buyer pages for buyers only, factory pages for factories only. */
class PortalKind
{
    public function handle(Request $request, Closure $next, string $kind)
    {
        if (Portal::kind($request->user()) !== $kind) {
            $notify[] = ['error', 'That page is not part of your account.'];

            return to_route('user.home')->withNotify($notify);
        }

        return $next($request);
    }
}
