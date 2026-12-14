<?php

namespace App\Http\Controllers\Employee\Auth;

use App\Http\Controllers\Controller;
use App\Models\HR\Employee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Employee panel authentication (guard: `employee`).
 *
 * Identity is the employee's ID code or their mobile number. Both are accepted
 * because every one of the current employee rows has an `emp_id` but a blank
 * `mobile` — matching on either means the panel works today and keeps working
 * once admins fill mobiles in.
 *
 * Only status = 'Active' employees are ever authenticated, and an employee with
 * no password set can never sign in (an admin has to set one first).
 */
class LoginController extends Controller
{
    public function create()
    {
        if (Auth::guard('employee')->check()) {
            return to_route('employee.dashboard');
        }

        return view('employee.auth.login', ['pageTitle' => 'Employee Login']);
    }

    public function store(Request $request)
    {
        $request->validate([
            'username' => 'required|string|max:40',
            'password' => 'required|string',
        ]);

        $username    = trim($request->username);
        $throttleKey = $this->throttleKey($username, $request);

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withInput($request->only('username'))
                ->withNotify([['error', __('Too many login attempts. Please try again in :seconds seconds.', ['seconds' => $seconds])]]);
        }

        $employee = Employee::where('emp_id', $username)
            ->orWhere('mobile', $username)
            ->first();

        // No such employee / no password set yet / wrong password. One message
        // for all three so the form cannot be used to discover valid ids.
        if (! $employee || blank($employee->password) || ! Hash::check($request->password, $employee->password)) {
            RateLimiter::hit($throttleKey);
            \App\Lib\Audit::login('failed', 'employee', $employee, $username);

            return back()
                ->withInput($request->only('username'))
                ->withNotify([['error', 'Invalid employee ID or password.']]);
        }

        if ($employee->status !== 'Active') {
            RateLimiter::hit($throttleKey);

            return back()
                ->withInput($request->only('username'))
                ->withNotify([['error', 'Your account is not active. Please contact the administrator.']]);
        }

        RateLimiter::clear($throttleKey);

        // A real sign-in is never an admin's visit.
        $request->session()->forget(\App\Http\Middleware\EmployeeAuthenticate::VIEWING);

        // `employees` has no remember_token column, so never remember.
        Auth::guard('employee')->login($employee);
        $request->session()->regenerate();

        return to_route('employee.dashboard')->withNotify([['success', 'Login successful.']]);
    }

    public function destroy(Request $request)
    {
        // An admin looking around goes back to the admin panel, still signed in.
        if ($request->session()->pull(\App\Http\Middleware\EmployeeAuthenticate::VIEWING)) {
            $id = Auth::guard('employee')->id();
            Auth::guard('employee')->logout();

            return to_route('admin.employee.show', $id)->withNotify([['success', 'Back in the admin panel.']]);
        }

        Auth::guard('employee')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('employee.login')->withNotify([['success', 'You have been logged out.']]);
    }

    protected function throttleKey($username, Request $request): string
    {
        return 'employee|' . Str::transliterate(Str::lower($username)) . '|' . $request->ip();
    }
}
