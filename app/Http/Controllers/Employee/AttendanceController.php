<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\HR\Attendance;
use App\Models\HR\AttendanceRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Check in and out for today, see a month, and ask for a correction. */
class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        $month = preg_match('/^\d{4}-\d{2}$/', (string) $request->month) ? $request->month : now()->format('Y-m');
        $id    = auth('employee')->id();

        $days = Attendance::where('employee_id', $id)
            ->whereBetween('date', [$month . '-01', date('Y-m-t', strtotime($month . '-01'))])
            ->orderByDesc('date')->paginate(31, ['*'], 'days_page')->withQueryString();

        return view('employee.attendance.index', [
            'pageTitle' => 'My Attendance',
            'month'     => $month,
            'days'      => $days,
            'today'     => Attendance::where('employee_id', $id)->where('date', now()->toDateString())->first(),
            'requests'  => AttendanceRequest::where('employee_id', $id)->latest()->take(10)->get(),
        ]);
    }

    /** The time is the server's, never the phone's. */
    public function checkIn()
    {
        return DB::transaction(function () {
            $employee = auth('employee')->user();
            $employee->newQuery()->lockForUpdate()->find($employee->id);

            $row = Attendance::firstOrNew(['employee_id' => $employee->id, 'date' => now()->toDateString()]);

            if ($row->in_time) {
                return back()->withNotify([['error', 'You have already checked in today.']]);
            }

            if (in_array($row->status, ['Leave', 'Medical_leave'], true)) {
                return back()->withNotify([['error', 'You are on approved leave today.']]);
            }

            $row->fill(['in_time' => now()->format('H:i:s'), 'status' => 'Present',
                'source' => session()->has(\App\Http\Middleware\EmployeeAuthenticate::VIEWING) ? 'Admin' : 'Self'])->save();

            return back()->withNotify([['success', 'Checked in at ' . now()->format('h:i A')]]);
        });
    }

    public function checkOut()
    {
        $row = Attendance::where('employee_id', auth('employee')->id())->where('date', now()->toDateString())->first();

        if (!$row?->in_time) {
            return back()->withNotify([['error', 'Check in first.']]);
        }

        if ($row->out_time) {
            return back()->withNotify([['error', 'You have already checked out today.']]);
        }

        $out = now()->format('H:i:s');
        $row->update(['out_time' => $out, 'total_hour' => Attendance::hoursBetween($row->in_time, $out)]);

        return back()->withNotify([['success', 'Checked out at ' . now()->format('h:i A')]]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'date'     => 'required|date|before_or_equal:today|after:' . now()->subDays(60)->toDateString(),
            'in_time'  => 'required|date_format:H:i',
            'out_time' => 'nullable|date_format:H:i|after:in_time',
            'reason'   => 'required|string|max:500',
        ]);

        $id = auth('employee')->id();

        if (AttendanceRequest::where('employee_id', $id)->where('date', $data['date'])->where('status', 'Pending')->exists()) {
            throw ValidationException::withMessages(['date' => 'A correction for that date is already waiting.']);
        }

        AttendanceRequest::create($data + ['employee_id' => $id, 'status' => 'Pending']);

        return back()->withNotify([['success', 'Correction request sent for approval.']]);
    }

    public function destroy($id)
    {
        AttendanceRequest::where('employee_id', auth('employee')->id())->where('status', 'Pending')->findOrFail($id)->delete();

        return back()->withNotify([['success', 'Request withdrawn.']]);
    }
}
