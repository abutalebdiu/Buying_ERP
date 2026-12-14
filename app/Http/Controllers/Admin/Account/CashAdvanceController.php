<?php

namespace App\Http\Controllers\Admin\Account;

use App\Models\Account\CashAdvance;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;


class CashAdvanceController extends Controller
{
    use \App\Traits\FiltersRequestInput;

    use \App\Traits\AjaxTable;


    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL'                => null,
            'Name'              => 'name',
            'Name(Bangla)'      => 'name_bn',
            'Total Amount'      => fn ($c) => number_format(0 + $c->deposit_sum, 2),
            'Expense Amount'    => fn ($c) => number_format(0 + $c->expense_sum, 2),
            'Return Amount'     => fn ($c) => number_format(0 + $c->return_sum, 2),
            'Available Balance' => fn ($c) => number_format(
                (0 + $c->deposit_sum) - (0 + $c->expense_sum) - (0 + $c->return_sum), 2
            ),
            'Status'            => 'status',
        ];
    }

    public function index(Request $request)
    {
        // The row summed three relations, twice each — six queries per row.
        // Aliased so the partial and the export read the same eager values.
        $query = CashAdvance::active()
            ->withSum('depositcashadvance as deposit_sum', 'amount')
            ->withSum('expensepaymenthistory as expense_sum', 'advance_amount')
            ->withSum('returncashadvance as return_sum', 'amount')
            ->latest();

        $this->applySearch($request, $query, ['name', 'name_bn']);
        // cash_advances has no date column — no date range on this screen.

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Cash Advance List')) {
            return $file;
        }

        $data['CashAdvances'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.accounts.CashAdvances.inc.table', $data)) {
            return $response;
        }

        return view('admin.accounts.CashAdvances.view', $data);
    }


    public function create()
    {
        return view('admin.accounts.CashAdvances.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255', \Illuminate\Validation\Rule::unique('cash_advances', 'name')->where(fn ($q) => $q->where('status', '!=', 'Deleted'))],
        ]);

        CashAdvance::create(array_merge($this->safeInput($request, ['status']), [
            'entry_id'  => auth('admin')->user()->id,
            'status'    => 'Active'
        ]));

        $notify[] = ['success', 'CashAdvance successfully Added'];
        return to_route('admin.cashadvance.index')->withNotify($notify);
    }

    public function show(CashAdvance $cashAdvance)
    {
         return view('admin.accounts.CashAdvances.show',compact('cashAdvance'));
    }

    public function edit(CashAdvance $cashadvance)
    {
        return view('admin.accounts.CashAdvances.edit',compact('cashadvance'));
    }

    public function update(Request $request, CashAdvance $cashadvance)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255', \Illuminate\Validation\Rule::unique('cash_advances', 'name')->ignore($cashadvance->id)->where(fn ($q) => $q->where('status', '!=', 'Deleted'))],
        ]);

        $cashadvance->update(array_merge($this->safeInput($request, ['status']), [
            'edit_id'  => auth('admin')->user()->id,
            'edit_at'  => now(),
        ]));

        $notify[] = ['success', 'Cash Advance successfully Updated'];
        return to_route('admin.cashadvance.index')->withNotify($notify);
    }

    public function destroy(CashAdvance $cashadvance)
    {
        if ($cashadvance->depositcashadvance()->exists() || $cashadvance->returncashadvance()->exists() || $cashadvance->expensepaymenthistory()->exists()) {
            return back()->withNotify([['error', 'This advance account has transactions and cannot be deleted.']]);
        }

        $cashadvance->delete();
        $notify[] = ['success', "CashAdvance deleted successfully"];
        return back()->withNotify($notify);
    }
}
