<?php

namespace App\Http\Controllers\Admin\HR;

use App\Http\Controllers\Controller;
use App\Models\HR\Department;
use App\Models\HR\Employee;
use App\Models\HR\SalaryIncrement;
use App\Models\Setting\Month;
use App\Models\Setting\Year;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Annual salary review — a department at a time, which is how a raise round is
 * actually decided and signed off.
 *
 * Two ways to state a raise, because managers use both: a percentage across the
 * board, or a new figure typed against one name. A percentage entered on a row
 * is applied to that row's current salary; a new amount overrides it. Whichever
 * is used, the resulting row records where the salary came from and where it
 * went, so the raise can be explained a year later.
 *
 * The employee's salary_amount stays the single live figure payroll reads —
 * this table is the history behind it.
 */
class SalaryIncrementController extends Controller
{
    use \App\Traits\AjaxTable;

    protected function exportColumns(): array
    {
        return [
            'SL'          => null,
            'Date'        => fn ($i) => date('d-m-Y', strtotime($i->date)),
            'Employee ID' => 'employee.emp_id',
            'Employee'    => 'employee.name',
            'Department'  => 'employee.department.name',
            'Effective'   => fn ($i) => trim(optional($i->month)->name . ' ' . optional($i->year)->name),
            'Previous'    => fn ($i) => number_format((float) $i->previous_amount, 2),
            'Increment'   => fn ($i) => number_format((float) $i->increment_amount, 2),
            'Percent'     => fn ($i) => number_format((float) $i->increment_percent, 2) . '%',
            'New Salary'  => fn ($i) => number_format((float) $i->new_amount, 2),
            'Note'        => 'note',
        ];
    }

    /** The history: every raise ever given, newest first. */
    public function index(Request $request)
    {
        $query = SalaryIncrement::active()
            ->with([
                'employee:id,name,emp_id,department_id',
                'employee.department:id,name',
                'month:id,name',
                'year:id,name',
            ])
            ->latest();

        if ($request->employee_id) {
            $query->where('employee_id', $request->employee_id);
        }

        if ($request->department_id) {
            $query->whereHas('employee', fn ($q) => $q->where('department_id', $request->department_id));
        }

        $this->applySearch($request, $query, ['note', 'employee.name', 'employee.emp_id']);
        $this->applyDateRange($request, $query, 'date');

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Salary Increment History')) {
            return $file;
        }

        $data['totalAmount'] = (clone $query)->reorder()->sum('increment_amount');
        $data['increments']  = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.hr.salaryincrements.inc.table', $data)) {
            return $response;
        }

        $data['employees']   = Employee::active()->orderBy('name')->get(['id', 'name', 'emp_id']);
        $data['departments'] = Department::orderBy('position')->get(['id', 'name']);

        return view('admin.hr.salaryincrements.view', $data);
    }

    /**
     * The review sheet. A department has to be chosen first — listing every
     * employee in the company on one raise form invites mistakes.
     */
    public function create(Request $request)
    {
        $data['departments']   = Department::orderBy('position')->get(['id', 'name']);
        $data['months']        = Month::get(['id', 'name']);
        $data['years']         = Year::orderBy('name', 'DESC')->get(['id', 'name']);
        $data['department_id'] = $request->department_id;

        $data['employees'] = $request->department_id
            ? Employee::active()->where('department_id', $request->department_id)
                ->orderBy('name')->get(['id', 'name', 'emp_id', 'designation', 'salary_amount'])
            : collect();

        return view('admin.hr.salaryincrements.create', $data);
    }

    /**
     * Apply the sheet. Rows with no change are skipped rather than written as a
     * zero-value raise, so the history stays readable.
     */
    public function store(Request $request)
    {
        $request->validate([
            'date'                => 'required|date',
            'effective_month_id'  => 'required|exists:months,id',
            'effective_year_id'   => 'required|exists:years,id',
            'employee_id'         => 'required|array|min:1',
            'employee_id.*'       => 'required|exists:employees,id',
            'new_amount'          => 'nullable|array',
            'new_amount.*'        => 'nullable|numeric|min:0',
            'percent'             => 'nullable|array',
            'percent.*'           => 'nullable|numeric|min:0|max:100',
            'note'                => 'nullable|string',
        ]);

        $applied = 0;
        $total   = 0.0;

        DB::beginTransaction();
        try {
            foreach ($request->employee_id as $key => $employeeId) {
                $employee = Employee::find($employeeId);

                if (! $employee) {
                    continue;
                }

                $previous = (float) $employee->grosssalary($employee->id);
                $percent  = (float) ($request->percent[$key] ?? 0);
                $typed    = $request->new_amount[$key] ?? null;

                // A typed figure is a deliberate override and wins over the
                // percentage; otherwise the percentage builds the new figure.
                if (filled($typed) && (float) $typed > 0) {
                    $new = round((float) $typed, 2);
                } elseif ($percent > 0) {
                    $new = round($previous * (1 + $percent / 100), 2);
                } else {
                    continue;
                }

                $increment = round($new - $previous, 2);

                if (abs($increment) < 0.01) {
                    continue;
                }

                SalaryIncrement::create([
                    'employee_id'        => $employee->id,
                    'date'               => $request->date,
                    'effective_month_id' => $request->effective_month_id,
                    'effective_year_id'  => $request->effective_year_id,
                    'previous_amount'    => $previous,
                    'increment_amount'   => $increment,
                    // Derived, not trusted: if a figure was typed the stated
                    // percentage may be blank or stale, so it is recomputed from
                    // the money that actually changed.
                    'increment_percent'  => $previous > 0 ? round($increment / $previous * 100, 2) : 0,
                    'new_amount'         => $new,
                    'note'               => $request->note,
                    'entry_id'           => auth('admin')->id(),
                    'status'             => 'Active',
                ]);

                // Payroll for months before the effective one still uses the old figure.
                $employee->applySalary($new);

                $applied++;
                $total += $increment;
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()->withErrors(['error' => 'No salary was changed: ' . $e->getMessage()])->withInput();
        }

        if (! $applied) {
            return back()->withNotify([['error', 'No increment was entered.']])->withInput();
        }

        return to_route('admin.salaryincrement.index')->withNotify([['success',
            "Salary raised for {$applied} employees, total " . number_format($total, 2)]]);
    }

    public function show(SalaryIncrement $salaryincrement)
    {
        $salaryincrement->load(['employee.department', 'month', 'year', 'entryuser', 'edituser']);

        return view('admin.hr.salaryincrements.show', ['increment' => $salaryincrement]);
    }

    /**
     * Reversing a raise puts the previous salary back — but only if nothing has
     * changed it since, or the reversal would silently undo a later raise too.
     */
    public function destroy(SalaryIncrement $salaryincrement)
    {
        $employee = $salaryincrement->employee;

        DB::beginTransaction();
        try {
            if ($employee && abs((float) $employee->grosssalary($employee->id) - (float) $salaryincrement->new_amount) < 0.01) {
                $employee->applySalary((float) $salaryincrement->previous_amount);
                $restored = true;
            } else {
                $restored = false;
            }

            $salaryincrement->deleted_id = auth('admin')->id();
            $salaryincrement->save();
            $salaryincrement->delete();

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()->withNotify([['error', 'Could not delete: ' . $e->getMessage()]]);
        }

        return back()->withNotify([['success', $restored
            ? 'Increment removed and the previous salary restored.'
            : 'Increment removed. The salary was left as it is — it has changed since this raise.']]);
    }
}
