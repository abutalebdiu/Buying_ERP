<?php

namespace App\Http\Controllers\Admin\Expense;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\Expense\ExpensePaymentHistory;


class ExpensePaymentHistoryController extends Controller
{
    use \App\Traits\AjaxTable;


    /**
     * Declared once; drives both the PDF and the Excel sheet.
     *
     * The date comes from the parent expense — see index() — because this table
     * has no date column of its own.
     */
    protected function exportColumns(): array
    {
        return [
            'SL'             => null,
            'Date'           => fn ($p) => optional($p->expense)->date,
            'Invoice No'     => 'ex_invoice_no',
            'Voucher No'     => 'expense.voucher_no',
            'Payment Type'   => 'payment_type',
            'Advance Amount' => fn ($p) => number_format((float) $p->advance_amount, 2),
            'Account Amount' => fn ($p) => number_format((float) $p->amount, 2),
            'Total Amount'   => fn ($p) => number_format((float) $p->total_amount, 2),
            'Payment Method' => 'paymentmethod.name',
            'Account'        => 'account.title',
            'Status'         => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = ExpensePaymentHistory::active()
            ->with(['expense:id,voucher_no,date,invoice_no', 'paymentmethod:id,name', 'account:id,title'])
            ->latest();

        $this->applySearch($request, $query, [
            'ex_invoice_no', 'payment_type', 'expense.voucher_no', 'paymentmethod.name', 'account.title',
        ]);

        // NOT applyDateRange(): expense_payment_histories has no `date` column,
        // and asking for one threw "Unknown column 'date'" the moment anyone
        // touched the date inputs the screen shows. The business date of a
        // payment is the date of the expense it paid, so filter through that.
        $this->applyExpenseDateRange($request, $query);

        if ($request->payment_type) {
            $query->where('payment_type', $request->payment_type);
        }

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Expense Payment History')) {
            return $file;
        }

        $data['totalAmount']              = (clone $query)->reorder()->sum('total_amount');
        $data['expensespaymenthistories'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.expenses.expensespaymenthistories.inc.table', $data)) {
            return $response;
        }

        return view('admin.expenses.expensespaymenthistories.view', $data);
    }

    /** start_date / end_date against the parent expense's date. Either bound works alone. */
    protected function applyExpenseDateRange(Request $request, $query): void
    {
        $start = $request->input('start_date');
        $end   = $request->input('end_date');

        if (! $start && ! $end) {
            return;
        }

        $query->whereHas('expense', function ($q) use ($start, $end) {
            if ($start && $end) {
                $q->whereBetween('date', [$start, $end]);
            } elseif ($start) {
                $q->whereDate('date', '>=', $start);
            } else {
                $q->whereDate('date', '<=', $end);
            }
        });
    }


    /*
     * Expense payment history is a DERIVED ledger, exactly like transaction
     * history: a row is written by ExpenseController::store() when an expense is
     * paid, and Account::balance() sums this table to work out what is left in an
     * account. A hand-typed row or a hand-edited amount therefore moves a real
     * account balance with nothing to reconcile it against.
     *
     * Its create/store/show/edit/update/destroy actions were scaffold left-overs
     * and every one of them was broken:
     *
     *   - create.blade.php and edit.blade.php were HOTEL forms. edit referenced
     *     $hotel, which nothing passes, so the route returned 500;
     *   - store() and update() validated a `name` field that
     *     expense_payment_histories has no column for, so neither could succeed;
     *   - store() also set status 'Active', which is not in the column's enum
     *     ('Pending','Approved','Inactive','Deleted');
     *   - store() used redirect('admin.expensepaymenthistory.index') — a string,
     *     not a route name, so it would 404 on a literal URL of that text;
     *   - show() rendered a view that was never written.
     *
     * Nothing linked any of them. The route is now index-only; to change what an
     * expense cost, edit the expense, which keeps the payment and the ledger in
     * step (see ExpenseController::update()).
     */
}
