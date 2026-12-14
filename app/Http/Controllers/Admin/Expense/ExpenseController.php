<?php

namespace App\Http\Controllers\Admin\Expense;

use Exception;
use App\Models\HR\Employee;
use Illuminate\Http\Request;
use App\Models\Account\Account;
use App\Models\Expense\Expense;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Models\Account\CashAdvance;
use App\Models\Expense\ExpenseDetail;
use App\Models\Expense\ExpenseCategory;
use App\Models\Account\TransactionHistory;
use App\Models\Expense\ExpensePaymentHistory;
use PDF;
use App\Models\Order\Order;

class ExpenseController extends Controller
{
    use \App\Traits\ApprovesSubmissions;
    use \App\Traits\AjaxTable;

    /**
     * Approve an employee-submitted expense claim.
     *
     * Approval only makes the claim real — it does not pay it. The employee
     * panel never writes an ExpensePaymentHistory or a ledger row, so paying
     * remains a separate admin action on the existing screens.
     */
    public function approve(Expense $expense)
    {
        return $this->approveSubmission($expense, 'admin.expense.index', 'expense claim');
    }

    /** Send an employee claim back with a reason. */
    public function reject(Request $request, Expense $expense)
    {
        return $this->rejectSubmission($request, $expense, 'admin.expense.index', 'expense claim', 'note');
    }


    /**
     * Columns for the PDF and the Excel sheet.
     *
     * Declared once and used by both, so the two can never disagree. A null
     * spec is the row number; a string is an attribute or relation path; a
     * closure gets the record.
     */
    protected function exportColumns(): array
    {
        return [
            'SL'             => null,
            'Date'           => 'date',
            'Invoice No'     => 'invoice_no',
            'Voucher No'     => 'voucher_no',
            'Note'           => 'note',
            'Category'       => 'category.name',
            'Expense By'     => 'expense_by_name',
            'Order ID'       => 'order.invoice_no',
            'Expense Amount' => fn ($e) => number_format($e->total_amount, 2),
            'Advance Amount' => fn ($e) => number_format(0 + $e->payment_advance, 2),
            'Account Amount' => fn ($e) => number_format(0 + $e->payment_amount, 2),
            'Total Paid'     => fn ($e) => number_format(0 + $e->payment_total, 2),
            'Entry By'       => 'entryuser.name',
            'Status'         => 'status',
        ];
    }

    /**
     * Header text => column, for the headers whose cell is a plain column the export map does not name
     * (money held in a closure there). Click-to-sort reads this beside exportColumns(); see App\Lib\ListSort.
     */
    protected function sortableColumns(): array
    {
        return [
            'Expense Amount' => 'total_amount',
        ];
    }

    public function index(Request $request)
    {
        $data['expensecategories'] = ExpenseCategory::active()->orderBy('name')->get();

        // The row renders three sums over expensepaymenthistory plus four
        // belongsTo lookups; eager-loaded they cost one query each, not one per row.
        $query = Expense::query()
            ->with(['category:id,name', 'order:id,invoice_no', 'entryuser:id,name', 'expenseby:id,name', 'employee:id,name'])
            ->withSum('expensepaymenthistory as payment_advance', 'advance_amount')
            ->withSum('expensepaymenthistory as payment_amount', 'amount')
            ->withSum('expensepaymenthistory as payment_total', 'total_amount')
            ->latest();

        if ($request->category_id) {
            $query->where('category_id', $request->category_id);
        }

        // ?approval_status=Pending is the employee-submission review queue, and
        // it is where ApprovesSubmissions sends the admin back to after acting.
        if ($request->approval_status) {
            $query->where('approval_status', $request->approval_status);
        }

        $this->applySearch($request, $query, ['invoice_no', 'voucher_no', 'note', 'expense_by', 'category.name']);
        $this->applyDateRange($request, $query, 'date');

        // Exports run the same filtered query, unpaginated, so a downloaded
        // file can never contain rows the screen is hiding.
        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Expense List')) {
            return $file;
        }

        // The total belongs to the filter, not to the page the user is on.
        $data['totalAmount'] = (clone $query)->reorder()->sum('total_amount');
        $data['expenses']    = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.expenses.expenses.inc.table', $data)) {
            return $response;
        }

        $data['approval_status'] = $request->approval_status;
        $data['pendingCount']    = Expense::where('approval_status', 'Pending')->count();

        return view('admin.expenses.expenses.view', $data);
    }


    public function create()
    {
        $data['orders']            = Order::orderByDesc('id')->get(['id', 'invoice_no', 'customer_id']);
        $data['employees']         = Employee::active()->orderBy('name')->get();
        $data['expensecategories'] = ExpenseCategory::active()->orderBy('name')->get();
        $data['cashadvances']      = CashAdvance::where('status', 'Active')->orderBy('name')->get();
        $data += $this->scopeLists();

        return view('admin.expenses.expenses.create', $data);
    }


    public function store(Request $request)
    {
        $this->useItemTotal($request);

        $request->validate([
            'category_id'  => 'required|exists:expense_categories,id',
            'date'         => ['required', 'date', new \App\Rules\OpenFinancialYear],
            'total_amount' => 'required|numeric|gt:0',
            'order_id'     => 'nullable|exists:orders,id',
        ] + $this->scopeRules() + $this->paymentRules($request) + $this->itemRules(), [], \App\Lib\Funds::names() + ['cash_advance_id' => 'advance account', 'cost_center_id' => 'department'] + $this->itemNames());
        $warnings = $this->budgetCheck($request);

        DB::transaction(function () use ($request) {
            $expense = Expense::create([
                'voucher_no'   => $request->voucher_no ?? '',
                'category_id'  => $request->category_id,
                'expense_by'   => $request->expense_by,
                'order_id'     => $request->order_id,
                'branch_id'    => $request->branch_id ?: null,
                'cost_center_id' => $request->cost_center_id ?: null,
                'date'         => $request->date,
                'total_amount' => round((float) $request->total_amount, 2),
                'note'         => $request->note ?? '',
                'entry_id'     => auth('admin')->id(),
                'status'       => 'Paid',
                // Stated, not left to the column default. An admin entering an
                // expense is approving it — and the journal hook reads this
                // attribute on `saved`, where a default that the database fills
                // in afterwards is still null. Leaving it out meant every
                // admin-entered expense was missing from the books.
                'approval_status' => 'Approved',
            ]);
            $expense->update(['invoice_no' => 'EXP000' . $expense->id]);

            $this->saveItems($expense, $request);
            $this->settle($expense, $request);
        });

        return to_route('admin.expense.index')->withNotify(array_merge([['success', 'Expense successfully Added']], $warnings));
    }

    /** Paying an employee's claim after it has been approved. */
    public function payForm(Expense $expense)
    {
        if ($error = $this->notPayable($expense)) {
            return to_route('admin.expense.index')->withNotify([['error', $error]]);
        }

        $cashadvances = CashAdvance::where('status', 'Active')->orderBy('name')->get();
        $expense->load('category:id,name', 'employee:id,name', 'expensedetail');

        return view('admin.expenses.expenses.pay', compact('expense', 'cashadvances'));
    }

    public function pay(Request $request, Expense $expense)
    {
        $request->validate($this->paymentRules($request), [], \App\Lib\Funds::names() + ['cash_advance_id' => 'advance account']);

        DB::transaction(function () use ($request, $expense) {
            $expense = Expense::lockForUpdate()->findOrFail($expense->id);

            if ($error = $this->notPayable($expense)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['payment_type' => $error]);
            }

            $this->settle($expense, $request);
            $expense->update(['status' => 'Paid']);
        });

        return to_route('admin.expense.show', $expense->id)->withNotify([['success', 'Expense paid']]);
    }



    // public function store(Request $request)
    // {
    //     $request->validate([
    //         'category_id' => 'required',
    //         'total_amount' => 'required',
    //         'expense_date' => 'required',
    //     ]);

    //     // DB::beginTransaction();
    //     // try {

    //     $expense = Expense::create(array_merge($request->except('_token', 'name', 'qty', 'amount', 'payment_method_id', 'account_id','pay_amount'), [
    //         'entry_id' => auth('admin')->user()->id,
    //         'status' => 'Unpaid'
    //     ]));

    //     if (!empty($request->input('name'))) {
    //         foreach ($request->input('name') as $key => $value) {
    //             $expensedatail = new ExpenseDetail();
    //             $expensedatail->expense_id = $expense->id;
    //             $expensedatail->name = $request->input('name')[$key];
    //             $expensedatail->qty = $request->input('qty')[$key];
    //             $expensedatail->amount = $request->input('amount')[$key];
    //             $expensedatail->entry_id = auth('admin')->user()->id;
    //             $expensedatail->status = 'Active';
    //             $expensedatail->save();
    //         }
    //     }

    //     $expense->invoice_no = "EXP000" . $expense->id;
    //     $expense->save();


    //     if ($request->payment_method_id && $request->account_id && $request->pay_amount) {

    //         $expensepayment = new ExpensePaymentHistory();
    //         $expensepayment->ex_invoice_no = $expense->invoice_no;
    //         $expensepayment->expense_id = $expense->id;
    //         $expensepayment->amount = $request->pay_amount;
    //         $expensepayment->payment_method_id = $request->payment_method_id;
    //         $expensepayment->account_id = $request->account_id;
    //         $expensepayment->entry_id = auth("admin")->user()->id;
    //         $expensepayment->save();

    //         $expensepayment->txt_no = "OE000" . $expense->id;
    //         $expensepayment->save();

    //         $transactionhistory = new TransactionHistory();
    //         $transactionhistory->invoice_no = $expensepayment->txt_no;
    //         $transactionhistory->reference_no = '';
    //         $transactionhistory->module_id = 6; // Office Expense Payment
    //         $transactionhistory->module_invoice_id = $expensepayment->id;
    //         $transactionhistory->amount = $request->pay_amount;
    //         $transactionhistory->cdf_type = 'debit';
    //         $transactionhistory->payment_method_id = $request->payment_method_id;
    //         $transactionhistory->account_id = $request->account_id;
    //         $transactionhistory->note = $request->note;
    //         $transactionhistory->save();

    //         $account = Account::findOrFail($request->account_id);
    //         $transactionhistory->pre_balance = $account->main_balance;
    //         $transactionhistory->txt_no = 'TNH000' . $transactionhistory->id;
    //         $transactionhistory->save();


    //         $account->main_balance = $account->main_balance - $request->pay_amount;
    //         $account->save();

    //         // transaction hoar porer balance
    //         $transactionhistory->per_balance = $account->main_balance;
    //         $transactionhistory->save();


    //         if($request->pay_amount==$expense->total_amount)
    //         {
    //             $expense->status = 'Paid';
    //             $expense->save();
    //         }else{
    //             $expense->status = 'Partial';
    //             $expense->save();
    //         }

    //     }


    //     //   DB::commit();
    //     $notify[] = ['success', 'Expense successfully Added'];
    //     return to_route('admin.expense.index')->withNotify($notify);
    //     // } catch (Exception $e) {
    //     //     DB::rollBack();
    //     //     $notify[] = ['error', 'Something Wrong'];
    //     //     return to_route('admin.expense.create')->withNotify($notify);
    //     // }
    // }

    public function show(Expense $expense)
    {
        // The blade walks all four of these. Eager-loaded they cost one
        // query each instead of one per line item and per payment.
        $expense->load([
            'category:id,name',
            'order:id,invoice_no',
            'expenseby:id,name',
            'employee:id,name',
            'entryuser:id,name',
            'expensedetail',
            'expensepaymenthistory.paymentmethod:id,name',
            'expensepaymenthistory.account:id,title',
        ]);

        return view('admin.expenses.expenses.show', compact('expense'));
    }

    public function edit(Expense $expense)
    {
        $data['expense']           = $expense->load('expensedetail');
        $data['orders']            = Order::orderByDesc('id')->get(['id', 'invoice_no', 'customer_id']);
        $data['employees']         = Employee::active()->orderBy('name')->get();
        $data['expensecategories'] = ExpenseCategory::active()->orderBy('name')->get();

        // Shown read-only, so it is obvious how the expense was paid before
        // anyone changes the amount — and why a cash-advance one cannot be.
        $data['payment'] = ExpensePaymentHistory::with(['paymentmethod:id,name', 'account:id,title'])
            ->where('expense_id', $expense->id)
            ->first();
        $data += $this->scopeLists($expense);

        return view('admin.expenses.expenses.edit', $data);
    }

    public function update(Request $request, Expense $expense)
    {
        $this->useItemTotal($request);

        $request->validate([
            'category_id'  => 'required|exists:expense_categories,id',
            'date'         => ['required', 'date', new \App\Rules\OpenFinancialYear],
            'total_amount' => 'required|numeric|gt:0',
            'order_id'     => 'nullable|exists:orders,id',
        ] + $this->scopeRules() + $this->itemRules(), [], ['cost_center_id' => 'department'] + $this->itemNames());
        $warnings = $this->budgetCheck($request, $expense);

        DB::transaction(function () use ($request, $expense) {
            $newTotal = round((float) $request->total_amount, 2);
            $payment  = ExpensePaymentHistory::where('expense_id', $expense->id)->first();
            $changed  = $payment && abs((float) $payment->total_amount - $newTotal) > 0.009;

            if ($changed && $payment->payment_type !== 'Account') {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'total_amount' => 'This expense was paid using a cash advance, so the amount cannot be changed here. Delete it and enter it again.',
                ]);
            }

            $expense->fill([
                'voucher_no'   => $request->voucher_no,
                'category_id'  => $request->category_id,
                'expense_by'   => $request->expense_by,
                'order_id'     => $request->order_id ?: null,
                'branch_id'    => $request->branch_id ?: null,
                'cost_center_id' => $request->cost_center_id ?: null,
                'date'         => $request->date,
                'total_amount' => $newTotal,
                'note'         => $request->note ?? $expense->note,
                'edit_id'      => auth('admin')->id(),
                'edit_at'      => now(),
            ])->save();

            $this->saveItems($expense, $request);

            if ($payment) {
                $payment->setRelation('expense', $expense);

                if ($changed) {
                    $payment->fill(['total_amount' => $newTotal, 'amount' => $newTotal, 'edit_id' => auth('admin')->id(), 'edit_at' => now()])->save();
                }

                // The ledger row carries the expense's date and note.
                $payment->postToLedger();
            }
        });

        return to_route('admin.expense.index')->withNotify(array_merge([['success', 'Expense successfully Updated']], $warnings));
    }


    public function destroy(Expense $expense)
    {
        DB::transaction(function () use ($expense) {
            // One at a time, so each takes its ledger row and account balance with it.
            ExpensePaymentHistory::where('expense_id', $expense->id)->get()->each->delete();
            ExpenseDetail::where('expense_id', $expense->id)->delete();
            $expense->delete();
        });

        return back()->withNotify([['success', 'Expense deleted successfully']]);
    }

    // ------------------------------------------------------------------ branch, department and budget (design 7.14)

    /** Branches and departments for the expense form; a stopped one stays listed on the expense that already uses it. */
    private function scopeLists(?Expense $expense = null): array
    {
        $live = fn ($table, $keep) => DB::table($table)->whereNull('deleted_at')
            ->where(fn ($q) => $q->where('status', 'Active')->when($keep, fn ($q) => $q->orWhere('id', $keep)))
            ->orderBy('code')->get(['id', 'code', 'name'] + ($table === 'cost_centers' ? [3 => 'branch_id'] : []));

        return ['branches' => $live('branches', $expense?->branch_id), 'costCenters' => $live('cost_centers', $expense?->cost_center_id)];
    }

    private function scopeRules(): array
    {
        return [
            'branch_id'      => ['nullable', 'integer', \Illuminate\Validation\Rule::exists('branches', 'id')->whereNull('deleted_at')],
            'cost_center_id' => ['nullable', 'integer', \Illuminate\Validation\Rule::exists('cost_centers', 'id')->whereNull('deleted_at')],
        ];
    }

    /**
     * The department must belong to the branch, and is needed when the category's ledger asks for one. Then the
     * expense is held against approved budgets as the budget.control setting says: block refuses it, warn returns
     * the warnings to show after saving. On an edit, the expense's own posting is left out of what is spent.
     */
    private function budgetCheck(Request $request, ?Expense $expense = null): array
    {
        $branch = $request->branch_id ? (int) $request->branch_id : null;
        $cc     = $request->cost_center_id ? DB::table('cost_centers')->where('id', $request->cost_center_id)->first() : null;

        if ($cc && $branch && $cc->branch_id && (int) $cc->branch_id !== $branch) {
            throw \Illuminate\Validation\ValidationException::withMessages(['cost_center_id' => __('This department belongs to another branch.')]);
        }
        if ($cc && $cc->branch_id && ! $branch) {
            $branch = (int) $cc->branch_id;
            $request->merge(['branch_id' => $branch]);
        }

        $category = ExpenseCategory::find($request->category_id);
        $ledgerId = $category?->ledger_account_id ? (int) $category->ledger_account_id
            : \App\Lib\Journal::accountId(\App\Lib\ChartOfAccounts::OTHER_EXPENSE);
        $ledger = $ledgerId ? DB::table('ledger_accounts')->where('id', $ledgerId)->first(['name', 'cost_center_required']) : null;
        if ($ledger && $ledger->cost_center_required && ! $cc) {
            throw \Illuminate\Validation\ValidationException::withMessages(['cost_center_id' => __('The ledger :l needs a department on every cost.', ['l' => $ledger->name])]);
        }

        $control = \App\Support\Budget::setting('budget.control');
        if (! $ledgerId || $control === 'off') {
            return [];
        }
        $own = $expense ? \App\Lib\Journal::liveFor('expense', $expense->id)?->id : null;
        $over = \App\Support\Budget::overspend((string) $request->date, $ledgerId, $branch, $cc ? (int) $cc->id : null,
            round((float) $request->total_amount, 2), $own);
        if (! $over) {
            return [];
        }
        if ($control === 'block') {
            throw \Illuminate\Validation\ValidationException::withMessages(['total_amount' => array_map(fn ($m) => __('Over budget: ').$m, $over)]);
        }

        return array_map(fn ($m) => ['warning', __('Over budget: ').$m], $over);
    }

    /** Item lines, when given, are what the expense adds up to. */
    /** The item lines (name[], qty[], amount[]) and the voucher number, checked before anything is saved. */
    private function itemRules(): array
    {
        return [
            'voucher_no' => 'nullable|string|max:100',
            'name'       => 'nullable|array',
            'name.*'     => 'nullable|string|max:255',
            'qty'        => 'nullable|array',
            'qty.*'      => 'nullable|numeric|gt:0',
            'amount'     => 'nullable|array',
            'amount.*'   => 'nullable|numeric|min:0',
            'expense_by' => 'nullable|string|max:255',
            'note'       => 'nullable|string|max:1000',
        ];
    }

    /** "quantity on line 2" in the message, not "qty.1". */
    private function itemNames(): array
    {
        return ['name.*' => 'item name', 'qty.*' => 'quantity', 'amount.*' => 'amount', 'voucher_no' => 'voucher no.'];
    }

    private function useItemTotal(Request $request): void
    {
        $total = collect($request->input('name', []))
            ->map(fn ($name, $i) => blank($name) ? 0 : (float) ($request->input('amount')[$i] ?? 0))
            ->sum();

        if ($total > 0) {
            $request->merge(['total_amount' => round($total, 2)]);
        }
    }

    private function saveItems(Expense $expense, Request $request): void
    {
        if (empty($request->input('name'))) {
            return;
        }

        ExpenseDetail::where('expense_id', $expense->id)->delete();

        foreach ($request->input('name') as $key => $name) {
            if (blank($name)) {
                continue;
            }

            ExpenseDetail::create([
                'expense_id' => $expense->id,
                'name'       => $name,
                'qty'        => $request->input('qty')[$key] ?? 1,
                'amount'     => $request->input('amount')[$key] ?? 0,
                'entry_id'   => auth('admin')->id(),
                'status'     => 'Active',
            ]);
        }
    }

    private function paymentRules(Request $request): array
    {
        $rules = ['payment_type' => 'required|in:Account,Advanced,Both'];

        if ($request->payment_type !== 'Account') {
            $rules['cash_advance_id'] = 'required|exists:cash_advances,id';
        }

        return $request->payment_type === 'Advanced' ? $rules : $rules + \App\Lib\Funds::rules($request);
    }

    /**
     * Records how an expense was paid. The advance balance is read here — what
     * the browser shows is only a hint.
     */
    private function settle(Expense $expense, Request $request): void
    {
        $total   = round((float) $expense->total_amount, 2);
        $type    = $request->payment_type;
        $advance = 0.0;

        if ($type !== 'Account') {
            $holder    = CashAdvance::lockForUpdate()->findOrFail($request->cash_advance_id);
            $available = round((float) $holder->balance($holder->id), 2);
            $advance   = round(max(0, min($available, $total)), 2);

            if ($type === 'Advanced' && $total > $available + 0.009) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'cash_advance_id' => 'This advance holds only ' . number_format(max(0, $available), 2) . '.',
                ]);
            }

            if ($type === 'Both' && $advance <= 0) {
                throw \Illuminate\Validation\ValidationException::withMessages(['cash_advance_id' => 'This advance has no balance. Pay from the account.']);
            }
        }

        $fromAccount = round($total - $advance, 2);

        $payment = new ExpensePaymentHistory([
            'ex_invoice_no'     => $expense->invoice_no,
            'expense_id'        => $expense->id,
            'payment_type'      => $type,
            'cash_advance_id'   => $type === 'Account' ? null : $request->cash_advance_id,
            'advance_amount'    => $advance,
            'amount'            => $fromAccount,
            'total_amount'      => $total,
            'payment_method_id' => $fromAccount > 0 ? $request->payment_method_id : null,
            'account_id'        => $fromAccount > 0 ? $request->account_id : null,
            'entry_id'          => auth('admin')->id(),
        ]);
        $payment->setRelation('expense', $expense);
        $payment->save();
    }

    private function notPayable(Expense $expense): ?string
    {
        if ($expense->approval_status !== 'Approved') {
            return 'Only an approved expense can be paid.';
        }

        return $expense->expensepaymenthistory()->exists() ? 'This expense has already been paid.' : null;
    }
}
