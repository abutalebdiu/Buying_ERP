<?php

namespace App\Http\Controllers\Admin\Account;

use Illuminate\Http\Request;
use App\Models\Account\Account;
use App\Models\Account\Withdrawal;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Models\Account\TransactionHistory;

class WithdrawalController extends Controller
{
    use \App\Traits\FiltersRequestInput;

    use \App\Traits\AjaxTable;

    use \App\Traits\SyncsLedger;


    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL'             => null,
            'Date'           => 'date',
            'Tnx No'         => 'tnx_no',
            'Payment Method' => 'paymentmethod.name',
            'Account'        => 'account.title',
            'Amount'         => fn ($w) => number_format($w->amount, 2),
            'Note'           => 'note',
            'Entry User'     => 'entryuser.name',
            'Entry At'       => fn ($w) => optional($w->created_at)?->format('d M Y h:i A'),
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
        $query = Withdrawal::active()
            ->with(['paymentmethod:id,name', 'account:id,title', 'entryuser:id,name'])
            ->latest();

        $this->applySearch($request, $query, ['tnx_no', 'note', 'paymentmethod.name', 'account.title']);
        $this->applyDateRange($request, $query, 'date');

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Withdrawal List')) {
            return $file;
        }

        $data['totalAmount'] = (clone $query)->reorder()->sum('amount');
        $data['withdrawals'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.accounts.withdrawals.inc.table', $data)) {
            return $response;
        }

        return view('admin.accounts.withdrawals.view', $data);
    }

    public function create()
    {
        return view('admin.accounts.withdrawals.create');
    }

    public function store(Request $request)
    {
        $this->save(new Withdrawal(['entry_id' => auth('admin')->id(), 'status' => 'Active']), $request);

        return to_route('admin.withdrawal.index')->withNotify([['success', 'Withdrawal successfully Added']]);
    }

    public function show(Withdrawal $withdrawal)
    {
        return view('admin.accounts.withdrawals.show', compact('withdrawal'));
    }

    public function edit(Withdrawal $withdrawal)
    {
        return view('admin.accounts.withdrawals.edit', compact('withdrawal'));
    }

    public function update(Request $request, Withdrawal $withdrawal)
    {
        $withdrawal->fill(['edit_id' => auth('admin')->id(), 'edit_at' => now()]);
        $this->save($withdrawal, $request);

        return to_route('admin.withdrawal.index')->withNotify([['success', 'Withdrawal successfully Updated']]);
    }

    public function destroy(Withdrawal $withdrawal)
    {
        \Illuminate\Support\Facades\DB::transaction(fn () => $withdrawal->delete());

        return back()->withNotify([['success', 'Withdrawal deleted successfully']]);
    }

    private function save(Withdrawal $withdrawal, Request $request): void
    {
        $request->validate([
            'amount' => 'required|numeric|gt:0',
            'date'   => ['required', 'date', new \App\Rules\OpenFinancialYear],
            'note'   => 'nullable|string|max:1000',
        ] + \App\Lib\Funds::rules($request), [], \App\Lib\Funds::names());

        \Illuminate\Support\Facades\DB::transaction(function () use ($withdrawal, $request) {
            \App\Models\Account\Account::lockForUpdate()->find($request->account_id);

            $withdrawal->fill($request->only(['payment_method_id', 'account_id', 'date', 'note']) + [
                'amount' => round((float) $request->amount, 2),
            ])->save();

            if (!$withdrawal->tnx_no) {
                $withdrawal->tnx_no = 'AW00' . $withdrawal->id;
                $withdrawal->save();
            }
        });
    }
}
