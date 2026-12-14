<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards every /employee/* page.
 *
 * Two checks, in order:
 *   1. Authenticated on the `employee` guard.
 *   2. The employee row is STILL status = 'Active'. Someone deactivated while
 *      logged in is signed out on their very next request.
 *
 * An admin may open an employee's portal (Admin\HR\EmployeeController::portal).
 * The session then carries VIEWING = admin id; such a visit lasts only as long
 * as that admin stays signed in, and leaving it never signs the admin out.
 *
 * Registered as the `auth.employee` alias. The stock `auth:employee` alias is
 * not reusable here because App\Http\Middleware\Authenticate redirects
 * unauthenticated visitors to the user login.
 */
class EmployeeAuthenticate
{
    public const VIEWING = 'employee_viewed_by_admin';

    public function handle(Request $request, Closure $next): Response
    {
        $viewer = $request->session()->get(self::VIEWING);

        if ($viewer && (int) Auth::guard('admin')->id() !== (int) $viewer) {
            Auth::guard('employee')->logout();
            $request->session()->forget(self::VIEWING);

            return to_route('employee.login')->withNotify([['error', 'Please sign in to continue.']]);
        }

        if (! Auth::guard('employee')->check()) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'Unauthenticated.'], 401);
            }

            return to_route('employee.login')->withNotify([['error', 'Please sign in to continue.']]);
        }

        $employee = Auth::guard('employee')->user();

        if (! $employee || $employee->status !== 'Active') {
            Auth::guard('employee')->logout();

            if ($viewer) {
                $request->session()->forget(self::VIEWING);

                return to_route('admin.employee.index')->withNotify([['error', 'That employee is no longer active.']]);
            }

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json(['error' => 'Your account is not active.'], 403);
            }

            return to_route('employee.login')
                ->withNotify([['error', 'Your account is no longer active. Please contact the administrator.']]);
        }

        return $next($request);
    }
}
