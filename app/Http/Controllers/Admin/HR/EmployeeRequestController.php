<?php

namespace App\Http\Controllers\Admin\HR;

use App\Http\Controllers\Controller;
use App\Lib\EmployeeRequests;
use App\Lib\Funds;
use App\Models\HR\Attendance;
use App\Models\HR\Employee;
use App\Models\HR\SalaryGenerate;
use App\Models\Setting\Month;
use App\Models\Setting\Year;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The approval desk for what employees send from their portal. Money requests
 * (advance, loan) are paid from the chosen account at the moment of approval;
 * conveyance is only approved here and paid on the payment screen.
 */
class EmployeeRequestController extends Controller
{
    public function index(Request $request)
    {
        $counts = EmployeeRequests::counts();
        $type   = array_key_exists((string) $request->type, $counts) ? $request->type : null;
        $rows   = collect();

        foreach (EmployeeRequests::TYPES as $key => $config) {
            if ($type && $key !== $type) {
                continue;
            }

            foreach (EmployeeRequests::pending($key)->latest()->take(200)->get() as $row) {
                $rows->push(['type' => $key, 'config' => $config, 'row' => $row]);
            }
        }

        $employees = Employee::whereIn('id', $rows->pluck('row.employee_id')->filter()->unique())->get(['id', 'name', 'emp_id'])->keyBy('id');
        $rows      = \App\Lib\PageOf::collection($request, $rows->sortByDesc(fn ($r) => (string) $r['row']->created_at)->values());

        return view('admin.hr.requests.index', compact('rows', 'counts', 'type', 'employees'));
    }

    public function show(string $type, int $id)
    {
        $row = $this->find($type, $id);

        return view('admin.hr.requests.show', [
            'type'     => $type,
            'config'   => EmployeeRequests::TYPES[$type],
            'row'      => $row,
            'employee' => Employee::find($row->employee_id),
            'pending'  => $row->{EmployeeRequests::TYPES[$type]['column']} === 'Pending',
            'months'   => Month::orderBy('id')->get(['id', 'name']),
            'years'    => Year::orderByDesc('name')->get(['id', 'name']),
        ]);
    }

    public function approve(Request $request, string $type, int $id)
    {
        DB::transaction(function () use ($request, $type, $id) {
            $this->{'approve' . ucfirst($type)}($request, $this->pendingRow($type, $id));
        });

        return $this->decided('Request approved');
    }

    public function reject(Request $request, string $type, int $id)
    {
        $request->validate(['admin_note' => 'required|string|max:500'], [], ['admin_note' => 'reason']);

        DB::transaction(function () use ($request, $type, $id) {
            $row = $this->pendingRow($type, $id);

            $row->forceFill(['admin_note' => $request->admin_note] + $this->stamp() + match ($type) {
                // A refused claim never becomes payable.
                'conveyance' => ['approval_status' => 'Rejected'],
                'advance'    => ['status' => 'Cancel'],
                default      => ['status' => 'Rejected'],
            })->save();
        });

        return $this->decided('Request rejected');
    }

    // ---------------------------------------------------------------- approvals

    private function approveConveyance(Request $request, $row): void
    {
        $data = $request->validate([
            'amount'     => 'required|numeric|gt:0|max:999999999',
            'date'       => 'required|date',
            'admin_note' => 'nullable|string|max:500',
        ]);

        $row->forceFill($data + $this->monthOf($data['date']) + ['approval_status' => 'Approved', 'status' => 'Unpaid'] + $this->stamp())->save();
    }

    private function approveLeave(Request $request, $row): void
    {
        $data = $request->validate([
            'approved_start_date' => 'required|date',
            'approved_end_date'   => 'required|date|after_or_equal:approved_start_date',
            'admin_note'          => 'nullable|string|max:500',
        ]);

        $start = Carbon::parse($data['approved_start_date']);
        $end   = Carbon::parse($data['approved_end_date']);
        $span  = (int) $start->diffInDays($end) + 1;
        // Holidays and weekly offs on the list are not counted as leave (setting hr.leave_skip_holidays).
        [$days, $off] = \App\Support\Hr::leaveDays($start->toDateString(), $end->toDateString());

        if ($days === 0) {
            throw ValidationException::withMessages(['approved_start_date' => 'Every day in this range is a holiday or weekly off already, so there is no leave to approve.']);
        }

        if ($span > 366) {
            throw ValidationException::withMessages(['approved_end_date' => 'A leave cannot be longer than a year.']);
        }

        $name   = strtolower((string) $row->leavetype?->name);
        $status = str_contains($name, 'medical') ? 'Medical_leave' : (str_contains($name, 'short') ? 'Short_leave' : 'Leave');

        for ($day = $start->copy(); $day <= $end; $day->addDay()) {
            $record = Attendance::firstOrNew(['employee_id' => $row->employee_id, 'date' => $day->toDateString()]);

            // A day actually worked stays as it was recorded.
            if ($record->exists && $record->in_time && $status !== 'Short_leave') {
                continue;
            }

            // A holiday inside the leave is marked as the holiday it is, not as leave.
            $holiday = $off->get($day->toDateString());
            $record->fill(['status' => $holiday ? ($holiday->type === 'weekly' ? 'Weekend' : 'Holiday') : $status,
                'source' => $holiday ? 'Holiday' : 'Leave', 'entry_id' => auth('admin')->id()])->save();
        }

        $row->forceFill([
            'status'              => 'Approved',
            'approved_start_date' => $start->toDateString(),
            'approved_end_time'   => $end->toDateString(),
            'day'                 => $days,
            'admin_note'          => $data['admin_note'] ?? null,
        ] + $this->stamp())->save();
    }

    private function approveAttendance(Request $request, $row): void
    {
        $data = $request->validate([
            'in_time'    => 'required|date_format:H:i',
            'out_time'   => 'nullable|date_format:H:i|after:in_time',
            'status'     => 'required|in:Present,Late',
            'admin_note' => 'nullable|string|max:500',
        ]);

        Attendance::firstOrNew(['employee_id' => $row->employee_id, 'date' => $row->date])->fill([
            'in_time'    => $data['in_time'],
            'out_time'   => $data['out_time'] ?? null,
            'total_hour' => Attendance::hoursBetween($data['in_time'], $data['out_time'] ?? null),
            'status'     => $data['status'],
            'source'     => 'Correction',
            'note'       => $row->reason,
            'entry_id'   => auth('admin')->id(),
        ])->save();

        $row->forceFill([
            'status'     => 'Approved',
            'in_time'    => $data['in_time'],
            'out_time'   => $data['out_time'] ?? null,
            'admin_note' => $data['admin_note'] ?? null,
        ] + $this->stamp())->save();
    }

    private function approveAdvance(Request $request, $row): void
    {
        $data = $request->validate([
            'amount'     => 'required|numeric|gt:0',
            'date'       => 'required|date',
            'month_id'   => 'required|exists:months,id',
            'year_id'    => 'required|exists:years,id',
            'admin_note' => 'nullable|string|max:500',
        ] + Funds::rules($request), [], Funds::names());

        $sheet = SalaryGenerate::where('employee_id', $row->employee_id)->where('month_id', $data['month_id'])->where('year_id', $data['year_id'])->first();

        if ($sheet && ($sheet->status === 'Paid' || $sheet->payments()->exists())) {
            throw ValidationException::withMessages(['month_id' => 'The salary for that month has already been paid. Choose a later month.']);
        }

        // Saving it as Paid takes the money from the account and posts the ledger.
        $row->forceFill($data + ['status' => 'Paid', 'year' => date('Y', strtotime($data['date']))] + $this->stamp())->save();
    }

    private function approveLoan(Request $request, $row): void
    {
        $data = $request->validate([
            'amount'             => 'required|numeric|gt:0',
            'total_amount'       => 'required|numeric|gte:amount',
            'monthly_settlement' => 'required|numeric|gt:0|lte:total_amount',
            'date'               => 'required|date',
            'start_month_id'     => 'required|exists:months,id',
            'year_id'            => 'required|exists:years,id',
            'admin_note'         => 'nullable|string|max:500',
        ] + Funds::rules($request), [], Funds::names() + ['monthly_settlement' => 'monthly instalment', 'year_id' => 'start year']);

        $row->forceFill($data + [
            'status'   => 'Approved',
            'interest' => round($data['total_amount'] - $data['amount'], 2),
            'year'     => date('Y', strtotime($data['date'])),
        ] + $this->stamp())->save();

        Employee::whereKey($row->employee_id)->update(['loan_installment' => $row->monthly_settlement]);
    }

    // ---------------------------------------------------------------- helpers

    private function find(string $type, int $id)
    {
        abort_unless((EmployeeRequests::TYPES[$type]['review'] ?? false), 404);

        return EmployeeRequests::TYPES[$type]['model']::findOrFail($id);
    }

    /** Locked, so one request cannot be decided twice. */
    private function pendingRow(string $type, int $id)
    {
        $row = $this->find($type, $id)->newQuery()->lockForUpdate()->findOrFail($id);

        if ($row->{EmployeeRequests::TYPES[$type]['column']} !== 'Pending') {
            throw ValidationException::withMessages(['request' => 'This request has already been decided.']);
        }

        return $row;
    }

    private function stamp(): array
    {
        return ['approved_id' => auth('admin')->id(), 'approved_at' => now()];
    }

    private function monthOf(string $date): array
    {
        $time = strtotime($date);

        return [
            'month_id' => (int) date('n', $time),
            'year_id'  => Year::firstOrCreate(['name' => date('Y', $time)])->id,
        ];
    }

    private function decided(string $message)
    {
        Cache::forget('pendingApprovalCounts');

        return to_route('admin.employeerequest.index')->withNotify([['success', $message]]);
    }
}
