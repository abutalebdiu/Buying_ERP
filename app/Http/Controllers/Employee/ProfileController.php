<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/** The employee's own details (read only) and password. */
class ProfileController extends Controller
{
    public function index()
    {
        return view('employee.profile', [
            'pageTitle' => 'My Profile',
            'employee'  => auth('employee')->user()->load('department'),
        ]);
    }

    public function password(Request $request)
    {
        // Admins set passwords on the employee form, not from inside the portal.
        if (session()->has(\App\Http\Middleware\EmployeeAuthenticate::VIEWING)) {
            return back()->withNotify([['error', 'Change an employee password from Admin → Employees → Edit.']]);
        }

        $request->validate([
            'current_password' => 'required|string',
            'password'         => ['required', 'string', 'max:100', 'confirmed', 'different:current_password', \Illuminate\Validation\Rules\Password::defaults()],
        ]);

        $employee = auth('employee')->user();

        if (!Hash::check($request->current_password, $employee->password)) {
            throw ValidationException::withMessages(['current_password' => 'The current password is not right.']);
        }

        $employee->password = $request->password;   // hashed by the model
        $employee->save();

        return back()->withNotify([['success', 'Password changed.']]);
    }
}
