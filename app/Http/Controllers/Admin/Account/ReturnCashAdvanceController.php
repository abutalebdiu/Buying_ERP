<?php

namespace App\Http\Controllers\Admin\Account;


use Illuminate\Http\Request;
use App\Models\Account\Account;
use Illuminate\Support\Facades\DB;
use App\Models\Account\CashAdvance;
use App\Http\Controllers\Controller;
use App\Models\Account\ReturnCashAdvance;
use App\Models\Account\TransactionHistory;


class ReturnCashAdvanceController extends Controller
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
            'Amount'               => fn ($r) => number_format($r->amount, 2),
            'Note'                 => 'note',
            'Status'               => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = ReturnCashAdvance::query()
            ->with(['cashadvance:id,name', 'paymentmethod:id,name', 'account:id,title'])
            ->latest();

        $this->applySearch($request, $query, ['note', 'cashadvance.name', 'paymentmethod.name', 'account.title']);
        $this->applyDateRange($request, $query, 'date');

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Return Cash Advance List')) {
            return $file;
        }

        $data['totalAmount']        = (clone $query)->reorder()->sum('amount');
        $data['returncashadvances'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.accounts.returncashadvances.inc.table', $data)) {
            return $response;
        }

        return view('admin.accounts.returncashadvances.view', $data);
    }

    public function create()
    {
        $data['cashAdvances'] = CashAdvance::active()->get();
        return view('admin.accounts.returncashadvances.create', $data);
    }

    public function store(Request $request)
    {
         $request->validate([
            'payment_method_id' => 'required|exists:payment_methods,id',
            'account_id'        => 'required|exists:accounts,id',
            'cash_advance_id'   => 'required|exists:cash_advances,id',
            'amount'            => 'required|numeric|min:0',
        ]);

        $this->assertAdvanceCovers((int) $request->cash_advance_id, (float) $request->amount);

        DB::beginTransaction();
        try {
            // Step 1: Get account and current balance
            $account = Account::findOrFail($request->account_id);
            $currentBalance = $account->balance($account->id);

            $deposit = ReturnCashAdvance::create(array_merge($this->safeInput($request), [
                'entry_id'  => auth('admin')->user()->id,
                'status'    => 'Paid'
            ]));

            $deposit->tnx_no = "RCA00" . $deposit->id;
            $deposit->save();


            // Step 3: Create TransactionHistory
            DB::commit();



        $notify[] = ['success', 'Return Cash Advance successfully Added'];
        return to_route('admin.returncashadvance.index')->withNotify($notify);

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Something went wrong: ' . $e->getMessage()])->withInput();
        }
    }

    public function show(ReturnCashAdvance $returnCashAdvance)
    {
         return view('admin.accounts.returncashadvances.show',compact('returnCashAdvance'));
    }

    public function edit(ReturnCashAdvance $returncashadvance)
    {
        // Implicit binding is case-sensitive: the route parameter is
        // {returncashadvance} but the argument was $returnCashAdvance, so
        // nothing was ever bound and the view received no record.
        $data['cashAdvances'] = CashAdvance::active()->get();

        return view('admin.accounts.returncashadvances.edit', compact('returncashadvance'), $data);
    }

    public function update(Request $request, ReturnCashAdvance $returncashadvance)
    {
        // Was `'name' => 'required'` — return_cash_advances has no `name` column
        // and the edit form never posted one, so every edit failed validation.
        // These are the fields store() validates and the form posts.
        $request->validate([
            'amount'            => 'required|numeric|min:0',
            'payment_method_id' => 'required|exists:payment_methods,id',
            'account_id'        => 'required|exists:accounts,id',
        ]);

        $this->assertAdvanceCovers(
            (int) ($request->cash_advance_id ?: $returncashadvance->cash_advance_id),
            (float) $request->amount - ((int) $request->cash_advance_id === (int) $returncashadvance->cash_advance_id || !$request->cash_advance_id ? (float) $returncashadvance->amount : 0)
        );

        DB::beginTransaction();
        try {
            $returncashadvance->update(array_merge($this->safeInput($request), [
                'edit_id'  => auth('admin')->user()->id,
                'edit_at'  => now(),
            ]));

            // The ledger row was left showing the old amount after an edit.
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Could not update the return cash advance: ' . $e->getMessage()])->withInput();
        }

        $notify[] = ['success', 'ReturnCashAdvance successfully Updated'];
        return to_route('admin.returncashadvance.index')->withNotify($notify);
    }

    public function destroy(ReturnCashAdvance $returncashadvance)
    {
        DB::beginTransaction();
        try {
            // Deleting only the advance left its ledger row behind, pointing at
            // an advance that no longer exists.
            $returncashadvance->delete();

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Could not delete the return cash advance: ' . $e->getMessage()]);
        }

        $notify[] = ['success', "ReturnCashAdvance deleted successfully"];
        return back()->withNotify($notify);
    }

    private function assertAdvanceCovers(int $id, float $amount): void
    {
        $holder  = \App\Models\Account\CashAdvance::find($id);
        $balance = $holder ? round((float) $holder->balance($holder->id), 2) : 0;

        if ($amount > $balance + 0.009) {
            throw \Illuminate\Validation\ValidationException::withMessages(['amount' => 'This advance holds only ' . number_format(max(0, $balance), 2) . '.']);
        }
    }
}
