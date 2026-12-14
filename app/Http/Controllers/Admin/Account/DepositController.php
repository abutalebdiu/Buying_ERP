<?php

namespace App\Http\Controllers\Admin\Account;

use Illuminate\Http\Request;
use App\Models\Account\Account;
use App\Models\Account\Deposit;
use Illuminate\Support\Facades\DB;

use App\Http\Controllers\Controller;

class DepositController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL'             => null,
            'Date'           => 'date',
            'TNX No'         => 'tnx_no',
            'Payment Method' => 'paymentmethod.name',
            'Mother Account' => 'account.title',
            'Amount'         => fn ($d) => number_format($d->amount, 2),
            'Note'           => 'note',
            'Entry User'     => 'entryuser.name',
            'Entry At'       => fn ($d) => optional($d->created_at)?->format('d M, Y h:i A'),
        ];
    }

    /**
     * The columns a deposit form is allowed to set.
     *
     * Deposit has $guarded = [], so array_merge($request->all(), ...) wrote ANY
     * posted field. Posting status=Deleted hid the deposit from this list while
     * its ledger row kept crediting the account, and posting a new tnx_no broke
     * removeLedger(), so a later delete orphaned the ledger row. Whitelisted.
     */
    protected function formFields(Request $request): array
    {
        return [
            'payment_method_id' => $request->payment_method_id,
            'account_id'        => $request->account_id,
            'amount'            => $request->amount,
            'note'              => $request->note,
            'date'              => $request->date ?: date('Y-m-d'),
        ];
    }

    /**
     * Header text => column, for the headers whose cell is a plain column the export map does not name
     * (money held in a closure there). Click-to-sort reads this beside exportColumns(); see App\Lib\ListSort.
     */
    protected function sortableColumns(): array
    {
        return [
            'Amount' => 'amount',
            'Entry At' => 'created_at',
        ];
    }

    public function index(Request $request)
    {
        // Three belongsTo lookups per row on the screen and in the export.
        $query = Deposit::active()
            ->with(['paymentmethod:id,name', 'account:id,title', 'entryuser:id,name'])
            ->latest();

        if ($request->account_id) {
            $query->where('account_id', $request->account_id);
        }

        $this->applySearch($request, $query, ['tnx_no', 'note', 'paymentmethod.name', 'account.title']);
        $this->applyDateRange($request, $query, 'date');

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Deposit List')) {
            return $file;
        }

        $data['totalAmount'] = (clone $query)->reorder()->sum('amount');
        $data['deposits']    = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.accounts.deposits.inc.table', $data)) {
            return $response;
        }

        $data['accounts'] = Account::orderBy('title')->get(['id', 'title']);

        return view('admin.accounts.deposits.view', $data);
    }

    public function create()
    {
        return view('admin.accounts.deposits.create');
    }

    public function store(Request $request)
    {
        $this->save(new Deposit(['year' => date('Y'), 'entry_id' => auth('admin')->user()->id, 'status' => 'Active']), $request);

        return to_route('admin.deposit.index')->withNotify([['success', 'Deposit successfully Added']]);
    }
    public function edit(Deposit $deposit)
    {
        // The $buyers query that used to live here was Viser template scaffolding:
        // it asked for users with type 'buyer' (the column is enum customer/
        // supplier) and eager-loaded a `buyeraccounts` relation User does not
        // declare. It only avoided a RelationNotFoundException because the where
        // clause matched nothing, and the edit blade never used it.
        return view('admin.accounts.deposits.edit', compact('deposit'));
    }

    public function update(Request $request, Deposit $deposit)
    {
        $deposit->fill(['edit_id' => auth('admin')->user()->id, 'edit_at' => now()]);
        $this->save($deposit, $request);

        return to_route('admin.deposit.index')->withNotify([['success', 'Deposit successfully Updated']]);
    }

    public function destroy(Deposit $deposit)
    {
        // Deleting the deposit removes its cash book row and brings the account's stored balance back with it.
        DB::transaction(fn () => $deposit->delete());

        return back()->withNotify([['success', 'Deposit deleted successfully']]);
    }

    private function save(Deposit $deposit, Request $request): void
    {
        $request->validate([
            'payment_method_id' => 'required|exists:payment_methods,id',
            'account_id'        => 'required|exists:accounts,id',
            'amount'            => 'required|numeric|min:0',
            'date'              => ['nullable', 'date', new \App\Rules\OpenFinancialYear],
        ]);

        // One unit: the deposit, its cash book row, and the balance of every account it touches.
        DB::transaction(function () use ($deposit, $request) {
            $deposit->fill($this->formFields($request))->save();

            if (!$deposit->tnx_no) {
                $deposit->tnx_no = 'AD000' . $deposit->id;
                $deposit->save();
            }
        });
    }

    /*
     * show() is gone: it rendered admin.accounts.deposits.show, a view that was
     * never written, so registering the route would have made it a 500. The
     * resource does not declare one, and the edit screen shows every column a
     * deposit has.
     */
}
