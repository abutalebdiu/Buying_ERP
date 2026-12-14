<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Lib\EmployeeRequests;
use App\Models\HR\Attendance;
use App\Models\HR\AttendanceApplication;

/** The first screen: today, what is waiting, and the employee's own money. */
class DashboardController extends Controller
{
    public function index()
    {
        $employee = auth('employee')->user();
        $requests = collect();
        $counts   = [];

        foreach (EmployeeRequests::TYPES as $type => $config) {
            $mine = fn () => $config['model']::query()->where('employee_id', $employee->id);

            $counts[$type] = $mine()->where($config['column'], 'Pending')->count();

            // Only what the employee asked for, not rows an admin entered for them.
            foreach ($mine()->latest()->take(5)->get() as $row) {
                $requests->push(['type' => $type, 'config' => $config, 'row' => $row, 'state' => self::state($row->{$config['column']})]);
            }
        }

        $month = [now()->startOfMonth()->toDateString(), now()->toDateString()];
        $days  = Attendance::where('employee_id', $employee->id)->whereBetween('date', $month)->get();

        return view('employee.dashboard', [
            'pageTitle' => 'Dashboard',
            'employee'  => $employee,
            'today'     => Attendance::where('employee_id', $employee->id)->where('date', now()->toDateString())->first(),
            'counts'    => $counts,
            'recent'    => $requests->sortByDesc(fn ($r) => (string) $r['row']->created_at)->take(8),
            'summary'   => [
                'present' => $days->whereIn('status', ['Present', 'Late'])->count(),
                'late'    => $days->where('status', 'Late')->count(),
                'leave'   => $days->whereIn('status', ['Leave', 'Medical_leave', 'Short_leave'])->count(),
                'leaveYear' => (int) AttendanceApplication::where('employee_id', $employee->id)->where('status', 'Approved')
                    ->whereYear('approved_start_date', now()->year)->get()->sum('day'),
            ],
            'money' => [
                'loan' => (float) $employee->loandue($employee->id),
                'pf'   => (float) $employee->pfBalance($employee->id),
                'advance' => (float) $employee->advancesalary($employee->id, now()->month, \App\Models\Setting\Year::where('name', now()->year)->value('id')),
                'conveyance' => (float) \App\Models\HR\ConveyanceAllowance::where('employee_id', $employee->id)->where('approval_status', 'Approved')
                    ->get()->sum(fn ($c) => max(0, $c->amount - $c->paidAmount())),
            ],
        ]);
    }

    /** Every module's wording reduced to the three words the employee needs. */
    public static function state(?string $value): string
    {
        return match ($value) {
            'Pending'            => 'Pending',
            'Rejected', 'Cancel' => 'Rejected',
            default              => 'Approved',
        };
    }
}
