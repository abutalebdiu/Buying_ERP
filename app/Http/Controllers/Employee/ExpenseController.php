<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\Expense\Expense;
use App\Models\Expense\ExpenseCategory;
use App\Models\Expense\ExpenseDetail;
use App\Traits\AjaxTable;
use App\Traits\EmployeeSubmits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Employee panel — expense claims.
 *
 * ⚠️ Deliberately NOT a copy of Admin\Expense\ExpenseController::store().
 *
 * The admin version records the expense AND pays it in one go: it writes an
 * ExpensePaymentHistory row, a TransactionHistory row and moves the account
 * balance. `Account::balance()` sums `expense_payment_histories`, so doing any
 * of that here would mean an unapproved claim immediately reduced a real
 * account balance.
 *
 * So an employee submits the *claim* only — the expense and its line items,
 * with `status = 'Unpaid'`. Payment stays an admin action, taken after approval
 * through the existing admin expense screens. Nothing an employee submits can
 * move money.
 */
class ExpenseController extends Controller
{
    use AjaxTable, EmployeeSubmits;

    protected string $model = Expense::class;

    public function index(Request $request)
    {
        $query = $this->applyFilters($this->ownQuery()->with('category')->latest(), $request);

        $data['expenses']  = $this->paginateFor($request, $query);
        $data['pageTitle'] = 'My Expense Claims';

        if ($response = $this->ajaxTable($request, 'employee.expenses.inc.table', $data)) {
            return $response;
        }

        return view('employee.expenses.index', $data);
    }

    public function create()
    {
        return view('employee.expenses.create', [
            'pageTitle'  => 'New Expense Claim',
            'categories' => ExpenseCategory::active()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'category_id'  => 'required|exists:expense_categories,id',
            'date'         => 'required|date',
            'total_amount' => 'required|numeric|min:0',
            'name'         => 'required|array',
            'name.*'       => 'required|string|max:255',
            'qty'          => 'required|array',
            'qty.*'        => 'required|numeric|min:0',
            'amount'       => 'required|array',
            'amount.*'     => 'required|numeric|min:0',
        ]);

        // The claim is what its items add up to, whatever total was typed.
        $items = collect($request->input('name'))->map(fn ($n, $i) => (float) ($request->input('amount')[$i] ?? 0))->sum();

        if ($items <= 0) {
            return back()->withInput()->withNotify([['error', 'Enter the amount of at least one item.']]);
        }

        $request->merge(['total_amount' => round($items, 2)]);

        try {
            DB::beginTransaction();

            $expense = Expense::create(array_merge([
                'voucher_no'   => $request->voucher_no ?? '',
                'category_id'  => $request->category_id,
                // The id, not the name: expense_by is the foreign key behind
                // Expense::expenseby(), and the admin form has always posted an
                // id. Writing a name here left the relation unresolvable.
                'expense_by'   => auth('employee')->id(),
                'date'         => $request->date,
                'total_amount' => (float) $request->total_amount,
                'note'         => $request->note ?? '',

                // A claim is unpaid until an admin approves and pays it. No
                // payment history, no ledger row, no account movement here.
                'status'       => 'Unpaid',
            ], $this->submissionAttributes()));

            $expense->invoice_no = 'EXP000' . $expense->id;
            $expense->save();

            foreach ($request->input('name') as $key => $value) {
                if (blank($value)) {
                    continue;
                }

                ExpenseDetail::create([
                    'expense_id' => $expense->id,
                    'name'       => $value,
                    'qty'        => $request->input('qty')[$key] ?? 1,
                    'amount'     => $request->input('amount')[$key] ?? 0,
                    'entry_id'   => 0,
                    'status'     => 'Active',
                ]);
            }

            DB::commit();

            return to_route('employee.expense.index')
                ->withNotify([['success', 'Expense claim submitted. It is now waiting for approval.']]);
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()
                ->withNotify([['error', 'Could not submit the claim: ' . $e->getMessage()]]);
        }
    }

    public function show($id)
    {
        return view('employee.expenses.show', [
            'pageTitle' => 'Expense Claim',
            'expense'   => $this->ownRecord($id)->load('expensedetail', 'category'),
        ]);
    }

    public function destroy($id)
    {
        $expense = $this->ownRecord($id);

        if (! $this->isEditable($expense)) {
            return back()->withNotify([['error', 'This claim has already been reviewed and can no longer be removed.']]);
        }

        DB::transaction(function () use ($expense) {
            ExpenseDetail::where('expense_id', $expense->id)->delete();
            $expense->delete();
        });

        return back()->withNotify([['success', 'Expense claim withdrawn.']]);
    }
}
