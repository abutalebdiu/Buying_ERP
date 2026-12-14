<?php

namespace App\Http\Controllers\Admin\HR;

use Illuminate\Http\Request;
use App\Models\HR\Attendance;
use App\Http\Controllers\Controller;
use App\Models\HR\Employee;

class AttendanceController extends Controller
{
    use \App\Traits\FiltersRequestInput;

    use \App\Traits\AjaxTable;


    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL'         => null,
            'Employee'   => 'employee.name',
            'Date'       => 'date',
            'In Time'    => fn ($a) => $a->in_time ? date('h:i A', strtotime($a->in_time)) : '',
            'Out Time'   => fn ($a) => $a->out_time ? date('h:i A', strtotime($a->out_time)) : '',
            'Duration'   => 'timeDuration',
            'Status'     => 'status',
            'Entry User' => 'entryuser.name',
        ];
    }

    public function index(Request $request)
    {
        $query = Attendance::query()
            ->with(['employee:id,name', 'entryuser:id,name'])
            ->latest();

        $this->applySearch($request, $query, ['status', 'employee.name']);
        $this->applyDateRange($request, $query, 'date');

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Attendance List')) {
            return $file;
        }

        $data['attendances'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.hr.attendances.inc.table', $data)) {
            return $response;
        }

        return view('admin.hr.attendances.view', $data);
    }


    public function create()
    {
        $data['employees'] = Employee::active()->get();
        return view('admin.hr.attendances.create',$data);
    }

    public function store(Request $request)
    {
        $this->save(new Attendance(['entry_id' => auth('admin')->id(), 'source' => 'Admin']), $request);

        return to_route('admin.attendance.index')->withNotify([['success', 'Attendance successfully Added']]);
    }

    public function show(Attendance $attendance)
    {
        return view('admin.humanresources.attendances.show', compact('attendance'));
    }

    public function edit(Attendance $attendance)
    {
        $data['employees'] = Employee::active()->get();
        return view('admin.hr.attendances.edit', compact('attendance'),$data);
    }

    public function update(Request $request, Attendance $attendance)
    {
        $attendance->fill(['edit_id' => auth('admin')->id(), 'edit_at' => now()]);
        $this->save($attendance, $request);

        return to_route('admin.attendance.index')->withNotify([['success', 'Attendance successfully Updated']]);
    }

    public function destroy(Attendance $attendance)
    {
        $attendance->delete();

        return back()->withNotify([['success', 'Attendance deleted successfully']]);
    }

    private function save(Attendance $attendance, Request $request): void
    {
        $data = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'date'        => 'required|date',
            'in_time'     => 'nullable|date_format:H:i,H:i:s',
            'out_time'    => 'nullable|date_format:H:i,H:i:s|after:in_time',
            'status'      => 'required|in:Present,Absent,Holiday,Weekend,Leave,Medical_leave,Short_leave,Late',
        ]);

        // One row per person per day.
        if (Attendance::where('employee_id', $data['employee_id'])->where('date', $data['date'])->where('id', '!=', (int) $attendance->id)->exists()) {
            throw \Illuminate\Validation\ValidationException::withMessages(['date' => 'Attendance for this employee on that date is already recorded.']);
        }

        $attendance->fill($data + ['total_hour' => Attendance::hoursBetween($data['in_time'] ?? null, $data['out_time'] ?? null)])->save();
    }
}
