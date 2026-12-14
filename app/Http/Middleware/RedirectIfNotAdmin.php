<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RedirectIfNotAdmin
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::guard('admin')->check()) {
            return to_route('admin.login');
        }

        // A session opened under an old password ends here.
        $admin = Auth::guard('admin')->user();
        $key   = 'admin_pw_' . $admin->id;
        $known = $request->session()->get($key);

        if ($known !== null && !hash_equals($known, (string) $admin->password)) {
            Auth::guard('admin')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return to_route('admin.login');
        }

        $request->session()->put($key, (string) $admin->password);

        return $next($request);
    }
}
