<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\HR\Loan;
use App\Models\HR\SalaryAdvance;
use App\Models\Setting\Month;
use App\Models\Setting\Year;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Asking for a salary advance or a loan. Nothing is paid until an admin approves. */
class MoneyRequestController extends Controller
{
    public function index(Request $request)
    {
        $employee = auth('employee')->user();

        return view('employee.money.index', [
            'pageTitle' => 'Advance & Loan',
            'advances'  => SalaryAdvance::where('employee_id', $employee->id)->latest()->paginate(10, ['*'], 'advance_page')->withQueryString(),
            'loans'     => Loan::where('employee_id', $employee->id)->latest()->paginate(10, ['*'], 'loan_page')->withQueryString(),
            'positions' => \App\Lib\EmployeeLoans::positions($employee->id)->keyBy(fn ($p) => $p['loan']->id),
            'months'    => Month::orderBy('id')->get(['id', 'name']),
            'salary'    => (float) $employee->grosssalary($employee->id),
        ]);
    }

    public function advance(Request $request)
    {
        $employee = auth('employee')->user();
        $salary   = (float) $employee->grosssalary($employee->id);

        $data = $request->validate([
            'amount'   => 'required|numeric|gt:0|max:' . ($salary > 0 ? $salary : 999999),
            'month_id' => 'required|exists:months,id',
            'year'     => 'required|integer|min:' . now()->year . '|max:' . (now()->year + 1),
            'note'     => 'required|string|max:500',
        ], ['amount.max' => 'An advance cannot be more than one month\'s salary.'], ['month_id' => 'salary month', 'note' => 'reason']);

        if (SalaryAdvance::where('employee_id', $employee->id)->where('status', 'Pending')->exists()) {
            throw ValidationException::withMessages(['amount' => 'You already have an advance request waiting.']);
        }

        SalaryAdvance::create([
            'employee_id' => $employee->id,
            'amount'      => $data['amount'],
            'month_id'    => $data['month_id'],
            'year_id'     => Year::firstOrCreate(['name' => (string) $data['year']])->id,
            'date'        => now()->toDateString(),
            'year'        => now()->year,
            'note'        => $data['note'],
            'status'      => 'Pending',
        ]);

        return back()->withNotify([['success', 'Advance request sent for approval.']]);
    }

    public function loan(Request $request)
    {
        $data = $request->validate([
            'loan_amount'        => 'required|numeric|gt:0|max:9999999',
            'monthly_settlement' => 'required|numeric|gt:0|lte:loan_amount',
            'loan_note'          => 'required|string|max:500',
        ], [], ['loan_amount' => 'loan amount', 'monthly_settlement' => 'monthly instalment', 'loan_note' => 'reason']);

        $id = auth('employee')->id();

        if (Loan::where('employee_id', $id)->where('status', 'Pending')->exists()) {
            throw ValidationException::withMessages(['loan_amount' => 'You already have a loan request waiting.']);
        }

        Loan::create([
            'employee_id'        => $id,
            'amount'             => $data['loan_amount'],
            'total_amount'       => $data['loan_amount'],
            'monthly_settlement' => $data['monthly_settlement'],
            'date'               => now()->toDateString(),
            'year'               => now()->year,
            'note'               => $data['loan_note'],
            'type'               => 'Regular',
            'status'             => 'Pending',
        ]);

        return back()->withNotify([['success', 'Loan request sent for approval.']]);
    }

    public function destroy(string $kind, $id)
    {
        abort_unless(in_array($kind, ['advance', 'loan'], true), 404);

        $model = $kind === 'loan' ? Loan::class : SalaryAdvance::class;
        $model::where('employee_id', auth('employee')->id())->where('status', 'Pending')->findOrFail($id)->delete();

        return back()->withNotify([['success', 'Request withdrawn.']]);
    }
}
