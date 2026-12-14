<?php

namespace App\Http\Controllers\Admin\HR;

use App\Http\Controllers\Controller;
use App\Models\Account\Account;
use App\Models\Account\TransactionHistory;
use App\Models\HR\Employee;
use App\Models\HR\Loan;
use App\Models\HR\LoanReturn;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * An employee handing loan money back in cash, outside the salary deduction.
 *
 * Money coming in, so the ledger row is a credit — the reverse of the loan
 * itself. A return is always booked against one named loan; an employee can
 * hold several, and a repayment that only knows who paid cannot say which
 * balance it cleared.
 */
class LoanReturnController extends Controller
{
    use \App\Traits\AjaxTable;
    use \App\Traits\SyncsLedger;

    /** The ledger module id for an employee loan return. */
    private const MODULE = 29;

    protected function exportColumns(): array
    {
        return [
            'SL'          => null,
            'Invoice'     => 'invoice_no',
            'Date'        => fn ($r) => date('d-m-Y', strtotime($r->date)),
            'Employee ID' => 'employee.emp_id',
            'Employee'    => 'employee.name',
            'Loan'        => 'loan.invoice_no',
            'Method'      => 'paymentmethod.name',
            'Account'     => 'account.title',
            'Amount'      => fn ($r) => number_format((float) $r->amount, 2),
            'Note'        => 'note',
        ];
    }

    public function index(Request $request)
    {
        $query = LoanReturn::active()
            ->with([
                'employee:id,name,emp_id',
                'loan:id,invoice_no,total_amount',
                'paymentmethod:id,name',
                'account:id,title',
            ])
            ->latest();

        foreach (['employee_id', 'loan_id'] as $filter) {
            if ($request->$filter) {
                $query->where($filter, $request->$filter);
            }
        }

        $this->applySearch($request, $query, ['invoice_no', 'note', 'employee.name', 'employee.emp_id']);
        $this->applyDateRange($request, $query, 'date');

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Employee Loan Return List')) {
            return $file;
        }

        $data['totalAmount'] = (clone $query)->reorder()->sum('amount');
        $data['loanreturns'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.hr.loanreturns.inc.table', $data)) {
            return $response;
        }

        $data['employees'] = Employee::active()->orderBy('name')->get(['id', 'name', 'emp_id']);

        return view('admin.hr.loanreturns.view', $data);
    }

    /** Reached from a loan row, so the loan is already chosen. */
    public function create(Request $request)
    {
        $request->validate(['loan_id' => 'required|exists:loans,id']);

        $loan = Loan::with('employee:id,name,emp_id')->findOrFail($request->loan_id);

        return view('admin.hr.loanreturns.create', [
            'loan'        => $loan,
            'outstanding' => $this->outstanding($loan),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'loan_id'           => 'required|exists:loans,id',
            'date'              => ['required', 'date', new \App\Rules\OpenFinancialYear],
            'amount'            => 'required|numeric|min:0.01',
            'payment_method_id' => 'required|exists:payment_methods,id',
            'account_id'        => 'required|exists:accounts,id',
            'note'              => 'nullable|string',
        ]);

        $amount = (float) $request->amount;

        DB::beginTransaction();
        try {
            // ACC-11. Lock the loan, THEN work out what is outstanding, inside the transaction: two returns racing for
            // the same balance can no longer both pass.
            $loan        = Loan::lockForUpdate()->findOrFail($request->loan_id);
            $outstanding = $this->outstanding($loan);

            // Returning more than is owed would leave the loan showing a negative
            // balance and the account holding money the employee never borrowed.
            if ($amount > $outstanding + 0.001) {
                DB::rollBack();

                return back()
                    ->withErrors(['amount' => 'Only ' . number_format($outstanding, 2) . ' is outstanding on this loan.'])
                    ->withInput();
            }

            $return = LoanReturn::create([
                'loan_id'           => $loan->id,
                'employee_id'       => $loan->employee_id,
                'date'              => $request->date,
                'amount'            => $amount,
                'payment_method_id' => $request->payment_method_id,
                'account_id'        => $request->account_id,
                'note'              => $request->note,
                'entry_id'          => auth('admin')->id(),
                'status'            => 'Active',
            ]);

            $return->invoice_no = 'ELR' . str_pad((string) $return->id, 5, '0', STR_PAD_LEFT);
            $return->save();

            $this->refreshEmployeeLoanTotals($loan->employee_id);

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()->withErrors(['error' => 'Nothing was saved: ' . $e->getMessage()])->withInput();
        }

        return to_route('admin.loanreturn.index')
            ->withNotify([['success', 'Loan return recorded — ' . $return->invoice_no]]);
    }

    public function show(LoanReturn $loanreturn)
    {
        $loanreturn->load(['employee', 'loan', 'paymentmethod', 'account', 'entryuser', 'edituser']);

        return view('admin.hr.loanreturns.show', ['return' => $loanreturn]);
    }

    public function edit(LoanReturn $loanreturn)
    {
        return view('admin.hr.loanreturns.edit', [
            'return'      => $loanreturn->load('loan', 'employee'),
            // What this row could grow to: what is still owed, plus what this
            // row itself already covers.
            'outstanding' => $this->outstanding($loanreturn->loan) + (float) $loanreturn->amount,
        ]);
    }

    public function update(Request $request, LoanReturn $loanreturn)
    {
        $request->validate([
            'date'              => ['required', 'date', new \App\Rules\OpenFinancialYear],
            'amount'            => 'required|numeric|min:0.01',
            'payment_method_id' => 'required|exists:payment_methods,id',
            'account_id'        => 'required|exists:accounts,id',
            'note'              => 'nullable|string',
        ]);

        $amount = (float) $request->amount;

        DB::beginTransaction();
        try {
            // ACC-11: lock the loan, then read what is available (inside the transaction).
            $loan      = Loan::lockForUpdate()->find($loanreturn->loan_id);
            $available = $this->outstanding($loan) + (float) $loanreturn->amount;

            if ($amount > $available + 0.001) {
                DB::rollBack();

                return back()
                    ->withErrors(['amount' => 'Only ' . number_format($available, 2) . ' is available on this loan.'])
                    ->withInput();
            }
            // Take the old credit back off the old account first — the account
            // itself may be changing.

            $loanreturn->update([
                'date'              => $request->date,
                'amount'            => $amount,
                'payment_method_id' => $request->payment_method_id,
                'account_id'        => $request->account_id,
                'note'              => $request->note,
                'edit_id'           => auth('admin')->id(),
                'edit_at'           => now(),
            ]);

            $this->refreshEmployeeLoanTotals($loanreturn->employee_id);

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()->withErrors(['error' => 'Could not update: ' . $e->getMessage()])->withInput();
        }

        return to_route('admin.loanreturn.index')->withNotify([['success', 'Loan return updated']]);
    }

    public function destroy(LoanReturn $loanreturn)
    {
        DB::beginTransaction();
        try {

            $employeeId = $loanreturn->employee_id;

            $loanreturn->deleted_id = auth('admin')->id();
            $loanreturn->save();
            $loanreturn->delete();

            $this->refreshEmployeeLoanTotals($employeeId);

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()->withNotify([['error', 'Could not delete: ' . $e->getMessage()]]);
        }

        return back()->withNotify([['success', 'Loan return deleted']]);
    }

    /**
     * What is still owed on one loan: the total borrowed, less what salary has
     * deducted for it and what has already been handed back.
     *
     * The salary side is apportioned across the employee's loans in the order
     * they were taken — payroll deducts a single monthly figure per employee,
     * not per loan, so the oldest loan is cleared first.
     */
    private function outstanding(?Loan $loan): float
    {
        if (! $loan) {
            return 0.0;
        }

        $position = \App\Lib\EmployeeLoans::positions((int) $loan->employee_id)->first(fn ($p) => $p['loan']->id === $loan->id);

        return $position ? $position['remaining'] : 0.0;
    }


    /** Keep the denormalised loan figures on the employee row honest. */
    private function refreshEmployeeLoanTotals($employeeId): void
    {
        if (! $employee = Employee::find($employeeId)) {
            return;
        }

        $employee->loan_amount = $employee->loantaken($employeeId);
        $employee->loan_paid   = $employee->loanpaid($employeeId);
        $employee->loan_due    = $employee->loandue($employeeId);
        $employee->save();
    }
}
