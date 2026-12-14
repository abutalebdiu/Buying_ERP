<?php

namespace App\Lib;

use App\Models\HR\Employee;
use App\Models\HR\Loan;
use App\Models\HR\LoanReturn;
use App\Models\HR\SalaryGenerate;
use App\Models\Setting\Year;
use Illuminate\Support\Collection;

/**
 * What an employee still owes on each loan.
 *
 * Instalments deducted from pay are credited to the oldest loan first; cash
 * returns belong to the loan they name.
 */
class EmployeeLoans
{
    /** @return Collection<int, array{loan: Loan, deducted: float, returned: float, remaining: float}> */
    public static function positions(int $employeeId, ?int $exceptSheet = null): Collection
    {
        $pool = (float) SalaryGenerate::where('employee_id', $employeeId)
            ->whereIn('status', ['Generated', 'Paid'])
            ->when($exceptSheet, fn ($q) => $q->where('id', '!=', $exceptSheet))
            ->sum('loan_amount');

        return Loan::where('employee_id', $employeeId)->where('status', 'Approved')->orderBy('id')->get()
            ->map(function (Loan $loan) use (&$pool) {
                $returned = (float) LoanReturn::where('loan_id', $loan->id)->where('status', 'Active')->sum('amount');
                $deducted = max(0, min($pool, (float) $loan->total_amount - $returned));
                $pool -= $deducted;

                return [
                    'loan'      => $loan,
                    'deducted'  => round($deducted, 2),
                    'returned'  => round($returned, 2),
                    'remaining' => round(max(0, (float) $loan->total_amount - $returned - $deducted), 2),
                ];
            });
    }

    /** The instalment to take from one month's pay: never more than is owed. */
    public static function installment(int $employeeId, int $monthId, int $yearId, ?int $exceptSheet = null): float
    {
        $years  = Year::pluck('name', 'id');
        $period = fn ($month, $year) => (int) ($years[$year] ?? 0) * 100 + (int) $month;
        $target = $period($monthId, $yearId);

        return round(self::positions($employeeId, $exceptSheet)
            ->filter(fn ($p) => $period($p['loan']->start_month_id, $p['loan']->year_id) <= $target)
            ->sum(fn ($p) => min((float) $p['loan']->monthly_settlement, $p['remaining'])), 2);
    }

    /** Everything owed, leaving one salary sheet out of the count. */
    public static function outstanding(int $employeeId, ?int $exceptSheet = null): float
    {
        return round(self::positions($employeeId, $exceptSheet)->sum('remaining'), 2);
    }

    /** The copies kept on the employee record. */
    public static function refresh(int $employeeId): void
    {
        if (!$employee = Employee::find($employeeId)) {
            return;
        }

        $employee->loan_amount = $employee->loantaken($employeeId);
        $employee->loan_paid   = $employee->loanpaid($employeeId);
        $employee->loan_due    = $employee->loandue($employeeId);
        $employee->save();
    }
}
