<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\HR\AttendanceApplication;
use App\Models\Setting\LeaveType;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Leave applications. */
class LeaveController extends Controller
{
    public function index()
    {
        $mine = AttendanceApplication::with('leavetype')->where('employee_id', auth('employee')->id());

        return view('employee.leave.index', [
            'pageTitle' => 'My Leave',
            'types'     => LeaveType::active()->orderBy('name')->get(),
            'rows'      => (clone $mine)->latest()->paginate(20),
            'taken'     => (clone $mine)->where('status', 'Approved')->whereYear('approved_start_date', now()->year)->get()
                ->groupBy(fn ($r) => $r->leavetype?->name)->map(fn ($g) => (int) $g->sum('day')),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'leave_type_id' => 'required|exists:leave_types,id',
            'start_date'    => 'required|date|after:' . now()->subDays(60)->toDateString(),
            'end_date'      => 'required|date|after_or_equal:start_date',
            'reason'        => 'required|string|max:1000',
        ], [], ['leave_type_id' => 'leave type']);

        $span = (int) Carbon::parse($data['start_date'])->diffInDays(Carbon::parse($data['end_date'])) + 1;
        // Holidays and weekly offs on the list are not leave days (setting hr.leave_skip_holidays).
        [$days, $off] = \App\Support\Hr::leaveDays($data['start_date'], $data['end_date']);

        if ($days === 0) {
            throw ValidationException::withMessages(['start_date' => 'Every day you chose is a holiday or weekly off already, so there is no leave to take.']);
        }

        if ($span > 90) {
            throw ValidationException::withMessages(['end_date' => 'One application can cover 90 days at most.']);
        }

        $id = auth('employee')->id();

        $overlap = AttendanceApplication::where('employee_id', $id)->whereIn('status', ['Pending', 'Approved'])->get()
            ->contains(fn ($r) => ($r->approved_start_date ?: $r->start_date) <= $data['end_date']
                && ($r->approved_end_time ?: $r->end_time) >= $data['start_date']);

        if ($overlap) {
            throw ValidationException::withMessages(['start_date' => 'You already have leave on some of those dates.']);
        }

        AttendanceApplication::create([
            'employee_id'   => $id,
            'leave_type_id' => $data['leave_type_id'],
            'start_date'    => $data['start_date'],
            'end_time'      => $data['end_date'],     // the column's name for the last day
            'day'           => $days,
            'reason'        => $data['reason'],
            'status'        => 'Pending',
        ]);

        return back()->withNotify([['success', 'Leave application sent for approval.']]);
    }

    public function destroy($id)
    {
        AttendanceApplication::where('employee_id', auth('employee')->id())->where('status', 'Pending')->findOrFail($id)->delete();

        return back()->withNotify([['success', 'Application withdrawn.']]);
    }
}
