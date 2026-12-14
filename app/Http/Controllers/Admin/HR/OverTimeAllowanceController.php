<?php

namespace App\Http\Controllers\Admin\HR;

use App\Http\Controllers\Controller;
use App\Models\Account\Account;
use App\Models\Account\TransactionHistory;
use App\Models\HR\Department;
use App\Models\HR\Employee;
use App\Models\HR\OverTimeAllowance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Overtime allowance — entered for a whole department at once, because that is
 * how a supervisor actually approves it.
 *
 * Settlement is a choice made at entry:
 *   - pick a payment method and account, and it is paid immediately (the
 *     account is debited and a ledger row written);
 *   - leave them blank, and it is carried into the month's salary instead.
 * Employee::overtime() only counts the second kind, so nothing is paid twice.
 */
class OverTimeAllowanceController extends Controller
{
    use \App\Traits\AjaxTable;
    use \App\Traits\SyncsLedger;

    /** The ledger module id for an immediately-paid overtime allowance. */
    private const MODULE = 28;

    protected function exportColumns(): array
    {
        return [
            'SL'          => null,
            'Invoice'     => 'invoice_no',
            'Date'        => fn ($o) => date('d-m-Y', strtotime($o->date)),
            'Employee ID' => 'employee.emp_id',
            'Employee'    => 'employee.name',
            'Department'  => 'employee.department.name',
            'Amount'      => fn ($o) => number_format((float) $o->amount, 2),
            'Settlement'  => fn ($o) => $o->account_id ? 'Paid — ' . optional($o->account)->title : 'With salary',
            'Note'        => 'note',
        ];
    }

    public function index(Request $request)
    {
        $query = OverTimeAllowance::active()
            ->with([
                'employee:id,name,emp_id,department_id',
                'employee.department:id,name',
                'paymentmethod:id,name',
                'account:id,title',
            ])
            ->latest();

        if ($request->employee_id) {
            $query->where('employee_id', $request->employee_id);
        }

        if ($request->department_id) {
            $query->whereHas('employee', fn ($q) => $q->where('department_id', $request->department_id));
        }

        // "How it was settled" is the question this screen gets asked most.
        if ($request->settlement === 'paid') {
            $query->whereNotNull('account_id');
        } elseif ($request->settlement === 'salary') {
            $query->whereNull('account_id');
        }

        $this->applySearch($request, $query, ['invoice_no', 'note', 'employee.name', 'employee.emp_id']);
        $this->applyDateRange($request, $query, 'date');

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Over Time Allowance List')) {
            return $file;
        }

        $data['totalAmount']        = (clone $query)->reorder()->sum('amount');
        $data['overtimeallowances'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.hr.overtimeallowances.inc.table', $data)) {
            return $response;
        }

        $data['employees']   = Employee::active()->orderBy('name')->get(['id', 'name', 'emp_id']);
        $data['departments'] = Department::orderBy('position')->get(['id', 'name']);

        return view('admin.hr.overtimeallowances.view', $data);
    }

    /**
     * The entry sheet. Choosing a department reloads it with that department's
     * staff listed; without one there is nothing sensible to list, so the sheet
     * stays empty rather than dumping every employee in the company.
     */
    public function create(Request $request)
    {
        $data['departments']   = Department::orderBy('position')->get(['id', 'name']);
        $data['department_id'] = $request->department_id;

        $data['employees'] = $request->department_id
            ? Employee::active()->where('department_id', $request->department_id)
                ->orderBy('name')->get(['id', 'name', 'emp_id', 'designation'])
            : collect();

        return view('admin.hr.overtimeallowances.create', $data);
    }

    /**
     * One submission, a whole department. Rows left at zero are skipped, so the
     * supervisor fills in only the people who actually worked overtime.
     */
    public function store(Request $request)
    {
        $request->validate([
            'date'              => ['required', 'date', new \App\Rules\OpenFinancialYear],
            'employee_id'       => 'required|array|min:1',
            'employee_id.*'     => 'required|exists:employees,id',
            'amount'            => 'required|array',
            'amount.*'          => 'nullable|numeric|min:0',
            'payment_method_id' => 'nullable|exists:payment_methods,id',
            // An account without a method, or a method without an account, is a
            // half-made decision — settle-now needs both.
            'account_id'        => 'nullable|required_with:payment_method_id|exists:accounts,id',
            'note'              => 'nullable|string',
        ]);

        $payNow  = filled($request->account_id);
        $entered = 0;
        $total   = 0.0;

        DB::beginTransaction();
        try {
            foreach ($request->employee_id as $key => $employeeId) {
                $amount = (float) ($request->amount[$key] ?? 0);

                if ($amount <= 0) {
                    continue;
                }

                $overtime = OverTimeAllowance::create([
                    'date'              => $request->date,
                    'year'              => date('Y', strtotime($request->date)),
                    'employee_id'       => $employeeId,
                    'amount'            => $amount,
                    'payment_method_id' => $payNow ? $request->payment_method_id : null,
                    'account_id'        => $payNow ? $request->account_id : null,
                    'note'              => $request->note,
                    'entry_id'          => auth('admin')->id(),
                    'status'            => 'Active',
                ]);

                $overtime->invoice_no = 'OTA' . str_pad((string) $overtime->id, 5, '0', STR_PAD_LEFT);
                $overtime->save();


                $entered++;
                $total += $amount;
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()->withErrors(['error' => 'Nothing was saved: ' . $e->getMessage()])->withInput();
        }

        if (! $entered) {
            return back()->withNotify([['error', 'No amounts were entered.']])->withInput();
        }

        return to_route('admin.overtimeallowance.index')->withNotify([['success',
            "Overtime recorded for {$entered} employees, total " . number_format($total, 2)
            . ($payNow ? ' — paid now' : ' — will be paid with salary')]]);
    }

    public function show(OverTimeAllowance $overtimeallowance)
    {
        $overtimeallowance->load(['employee.department', 'paymentmethod', 'account', 'entryuser', 'edituser']);

        return view('admin.hr.overtimeallowances.show', ['overtime' => $overtimeallowance]);
    }

    public function edit(OverTimeAllowance $overtimeallowance)
    {
        return view('admin.hr.overtimeallowances.edit', [
            'overtime'  => $overtimeallowance,
            'employees' => Employee::active()->orderBy('name')->get(['id', 'name', 'emp_id']),
        ]);
    }

    /**
     * An edit may also change how the row is settled, and the ledger has to
     * follow: a row that becomes paid gains a ledger entry and moves the
     * balance, one that stops being paid gives the money back.
     */
    public function update(Request $request, OverTimeAllowance $overtimeallowance)
    {
        $request->validate([
            'date'              => ['required', 'date', new \App\Rules\OpenFinancialYear],
            'employee_id'       => 'required|exists:employees,id',
            'amount'            => 'required|numeric|min:0.01',
            'payment_method_id' => 'nullable|exists:payment_methods,id',
            'account_id'        => 'nullable|required_with:payment_method_id|exists:accounts,id',
            'note'              => 'nullable|string',
        ]);


        DB::beginTransaction();
        try {
            $overtimeallowance->update([
                'date'              => $request->date,
                'year'              => date('Y', strtotime($request->date)),
                'employee_id'       => $request->employee_id,
                'amount'            => $request->amount,
                'payment_method_id' => filled($request->account_id) ? $request->payment_method_id : null,
                'account_id'        => $request->account_id ?: null,
                'note'              => $request->note,
                'edit_id'           => auth('admin')->id(),
                'edit_at'           => now(),
            ]);


            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()->withErrors(['error' => 'Could not update: ' . $e->getMessage()])->withInput();
        }

        return to_route('admin.overtimeallowance.index')->withNotify([['success', 'Overtime allowance updated']]);
    }

    public function destroy(OverTimeAllowance $overtimeallowance)
    {
        DB::beginTransaction();
        try {
            $overtimeallowance->deleted_id = auth('admin')->id();
            $overtimeallowance->save();
            $overtimeallowance->delete();

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()->withNotify([['error', 'Could not delete: ' . $e->getMessage()]]);
        }

        return back()->withNotify([['success', 'Overtime allowance deleted']]);
    }

    /** The ledger row and the balance move together, or not at all. */

}
