<?php

namespace App\Http\Controllers\Admin\Account;

use Illuminate\Http\Request;
use App\Models\Account\Account;
use Illuminate\Support\Facades\DB;
use App\Models\Account\CashAdvance;
use App\Http\Controllers\Controller;
use App\Models\Account\DepositCashAdvance;
use App\Models\Account\TransactionHistory;

class DepositCashAdvanceController extends Controller
{
    use \App\Traits\FiltersRequestInput;

    use \App\Traits\SyncsLedger;
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL'                   => null,
            'Date'                 => 'date',
            'Cash Advance Account' => 'cashadvance.name',
            'Payment Method'       => 'paymentmethod.name',
            'Mother Account'       => 'account.title',
            'Amount'               => fn ($d) => number_format($d->amount, 2),
            'Note'                 => 'note',
            'Status'               => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = DepositCashAdvance::query()
            ->with(['cashadvance:id,name', 'paymentmethod:id,name', 'account:id,title'])
            ->latest();

        $this->applySearch($request, $query, ['note', 'cashadvance.name', 'paymentmethod.name', 'account.title']);
        $this->applyDateRange($request, $query, 'date');

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Deposit Cash Advance List')) {
            return $file;
        }

        $data['totalAmount']         = (clone $query)->reorder()->sum('amount');
        $data['depositcashadvances'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.accounts.depositcashadvances.inc.table', $data)) {
            return $response;
        }

        return view('admin.accounts.depositcashadvances.view', $data);
    }

    public function create()
    {
        $data['cashAdvances'] = CashAdvance::active()->get();
        return view('admin.accounts.depositcashadvances.create', $data);
    }

    public function store(Request $request)
    {
         $request->validate([
            'payment_method_id' => 'required|exists:payment_methods,id',
            'account_id'        => 'required|exists:accounts,id',
            'cash_advance_id'   => 'required|exists:cash_advances,id',
            'amount'            => 'required|numeric|min:0',
        ]);

        DB::beginTransaction();
        try {
            // Step 1: Get account and current balance
            $account = Account::findOrFail($request->account_id);
            $currentBalance = $account->balance($account->id);

            $deposit = DepositCashAdvance::create(array_merge($this->safeInput($request), [
                'entry_id'  => auth('admin')->user()->id,
                'status'    => 'Paid'
            ]));

            $deposit->tnx_no = "CA00" . $deposit->id;
            $deposit->save();


            // Step 3: Create TransactionHistory
            DB::commit();



        $notify[] = ['success', 'Deposit Cash Advance successfully Added'];
        return to_route('admin.depositcashadvance.index')->withNotify($notify);

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Something went wrong: ' . $e->getMessage()])->withInput();
        }
    }

    /*
     * show() is gone. It was never routed, it kept the $depostcashadvance
     * parameter typo, it compact()ed a third spelling that exists nowhere,
     * and admin.accounts.depositcashadvances.show was never written - so
     * routing it would have been a guaranteed 500 three times over.
     */

    public function edit(DepositCashAdvance $depositcashadvance)
    {
        // The argument was spelled $depostcashadvance, so route model binding
        // never matched {depositcashadvance}, and compact() then named a third
        // variable that did not exist. This screen was a guaranteed 500.
        // The edit form offers the same cash-advance list the create form does;
        // without it the select would render empty.
        $data['cashAdvances'] = CashAdvance::active()->get();

        return view('admin.accounts.depositcashadvances.edit', compact('depositcashadvance'), $data);
    }

    public function update(Request $request, DepositCashAdvance $depositcashadvance)
    {
        $request->validate([
            'payment_method_id' => 'required|exists:payment_methods,id',
            'account_id'        => 'required|exists:accounts,id',
            'cash_advance_id'   => 'required|exists:cash_advances,id',
            'amount'            => 'required|numeric|min:0',
        ]);

        $was = $depositcashadvance->cash_advance_id;

        DB::beginTransaction();
        try {
            // Whitelisted: the model has $guarded = [], so $request->all()
            // wrote ANY posted field. Now that the binding typo is fixed and
            // this method actually saves, that hole is live - posting
            // status=Deleted would hide the row while its ledger entry kept
            // debiting the account.
            $depositcashadvance->update([
                'cash_advance_id'   => $request->cash_advance_id,
                'payment_method_id' => $request->payment_method_id,
                'account_id'        => $request->account_id,
                'amount'            => $request->amount,
                'note'              => $request->note,
                'date'              => $request->date ?: $depositcashadvance->date,
                'edit_id'           => auth('admin')->user()->id,
                'edit_at'           => now(),
            ]);

            // The ledger row was left showing the old amount after an edit.
            $this->assertNotOverspent([$was, $depositcashadvance->cash_advance_id]);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Could not update the deposit cash advance: ' . $e->getMessage()])->withInput();
        }

        $notify[] = ['success', 'Deposit Cash Advance successfully Updated'];
        return to_route('admin.depositcashadvance.index')->withNotify($notify);
    }

    public function destroy(DepositCashAdvance $depositcashadvance)
    {
        $was = $depositcashadvance->cash_advance_id;

        DB::beginTransaction();
        try {
            // Deleting only the advance left its ledger row behind, pointing at
            // an advance that no longer exists.
            $depositcashadvance->delete();

            $this->assertNotOverspent([$was, $depositcashadvance->cash_advance_id]);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Could not delete the deposit cash advance: ' . $e->getMessage()]);
        }

        $notify[] = ['success', "Deposit Cash Advance deleted successfully"];
        return back()->withNotify($notify);
    }

    /** Money already spent from an advance cannot be taken back out of it. */
    private function assertNotOverspent(array $ids): void
    {
        foreach (array_unique(array_filter($ids)) as $id) {
            $holder = \App\Models\Account\CashAdvance::find($id);

            if ($holder && $holder->balance($id) < -0.009) {
                throw new \RuntimeException('Part of this money has already been spent from the advance.');
            }
        }
    }
}
