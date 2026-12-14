<?php

namespace App\Http\Controllers\Admin\Account;

use Illuminate\Http\Request;
use App\Models\Account\Account;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Models\Account\PaymentMethod;
use App\Models\Account\AccountTransfer;
use App\Models\Account\TransactionHistory;


class AccountTransferController extends Controller
{
    use \App\Traits\FiltersRequestInput;

    use \App\Traits\AjaxTable;

    use \App\Traits\SyncsLedger;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL'             => null,
            'Payment Method' => 'paymentmethod.name',
            'Account Name'   => 'account.title',
            'Account Number' => 'account.account_number',
            'Amount'         => fn ($t) => number_format($t->amount, 2),
            'From Account'   => 'fromaccount.title',
            'Date'           => fn ($t) => optional($t->created_at)?->format('d M Y'),
            'Entry User'     => 'entryuser.name',
            'Status'         => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = AccountTransfer::active()
            ->with([
                'paymentmethod:id,name', 'account:id,title,account_number',
                'fromaccount:id,title', 'entryuser:id,name',
            ])
            ->latest();

        $this->applySearch($request, $query, [
            'paymentmethod.name', 'account.title', 'account.account_number', 'fromaccount.title',
        ]);
        // account_transfers has no `date` column; the screen shows created_at,
        // so that is what the range filters — not a substitute, the same value.
        $this->applyDateRange($request, $query, 'created_at');

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Account Transfer List')) {
            return $file;
        }

        $data['totalAmount']      = (clone $query)->reorder()->sum('amount');
        $data['accounttransfers'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.accounts.accounttransfers.inc.table', $data)) {
            return $response;
        }

        return view('admin.accounts.accounttransfers.view', $data);
    }

    public function create()
    {
        return view('admin.accounts.accounttransfers.create');
    }

    public function store(Request $request)
    {
        $this->save(new AccountTransfer(['entry_id' => auth('admin')->id(), 'status' => 'Settled']), $request);

        return to_route('admin.accounttransfer.index')->withNotify([['success', 'Account Transfer successfully Added']]);
    }

    public function show(AccountTransfer $accounttransfer)
    {
         return view('admin.accounts.accounttransfers.show',compact('accounttransfer'));
    }

    public function edit(AccountTransfer $accounttransfer)
    {
        $data['paymentmethods'] = PaymentMethod::get();
        return view('admin.accounts.accounttransfers.edit',compact('accounttransfer'),$data);
    }

    public function update(Request $request, AccountTransfer $accounttransfer)
    {
        $accounttransfer->fill(['edit_id' => auth('admin')->id(), 'edit_at' => now()]);
        $this->save($accounttransfer, $request);

        return to_route('admin.accounttransfer.index')->withNotify([['success', 'Account Transfer successfully Updated']]);
    }

    public function destroy(AccountTransfer $accounttransfer)
    {
        $accounts = [$accounttransfer->account_id, $accounttransfer->from_account_id];

        \Illuminate\Support\Facades\DB::transaction(function () use ($accounttransfer, $accounts) {
            $this->keepingBalances($accounts, function () use ($accounttransfer, $accounts) {
                $accounttransfer->delete();

                foreach (['credit', 'debit'] as $direction) {
                    \App\Lib\PaymentLedger::sync(9, $accounttransfer->id, (string) $accounttransfer->tnx_no, $direction, 0, [], false, true);
                }

                \App\Lib\PaymentLedger::syncAccounts($accounts);
            });
        });

        return back()->withNotify([['success', 'Account Transfer deleted successfully']]);
    }

    private function save(AccountTransfer $transfer, Request $request): void
    {
        $rules = \App\Lib\Funds::rules($request);

        $request->validate([
            'amount'                 => 'required|numeric|gt:0',
            'date'                   => ['required', 'date', new \App\Rules\OpenFinancialYear],
            'note'                   => 'nullable|string|max:1000',
            'from_payment_method_id' => 'required|exists:payment_methods,id',
            'from_account_id'        => ['required', 'different:account_id', \Illuminate\Validation\Rule::exists('accounts', 'id')->where('payment_method_id', $request->from_payment_method_id)],
        ] + $rules, ['from_account_id.different' => 'Choose two different accounts.'], \App\Lib\Funds::names() + [
            'from_payment_method_id' => 'source payment method', 'from_account_id' => 'source account',
        ]);

        $accounts = [$request->account_id, $request->from_account_id, $transfer->account_id, $transfer->from_account_id];

        \Illuminate\Support\Facades\DB::transaction(function () use ($transfer, $request, $accounts) {
            \App\Models\Account\Account::whereIn('id', array_filter($accounts))->lockForUpdate()->get();

            $this->keepingBalances($accounts, function () use ($transfer, $request, $accounts) {
                $transfer->fill($request->only(['payment_method_id', 'account_id', 'from_payment_method_id', 'from_account_id', 'date', 'note']) + [
                    'amount' => round((float) $request->amount, 2),
                    'year'   => date('Y', strtotime($request->date)),
                ])->save();

                if (!$transfer->tnx_no) {
                    $transfer->tnx_no = 'ABT00' . $transfer->id;
                    $transfer->save();
                }

                $sides = [
                    'credit' => [$transfer->account_id, $transfer->payment_method_id],
                    'debit'  => [$transfer->from_account_id, $transfer->from_payment_method_id],
                ];

                foreach ($sides as $direction => [$account, $method]) {
                    \App\Lib\PaymentLedger::sync(9, $transfer->id, $transfer->tnx_no, $direction, (float) $transfer->amount, [
                        'date'              => $transfer->date,
                        'account_id'        => $account,
                        'payment_method_id' => $method,
                        'client_id'         => null,
                        'note'              => $transfer->note,
                    ], false, true);
                }

                \App\Lib\PaymentLedger::syncAccounts($accounts);
            });
        });
    }

    /**
     * No account may be left overdrawn by the change — the source paying out
     * too much, or the destination losing money it has already spent.
     */
    private function keepingBalances(array $ids, \Closure $change): void
    {
        $accounts = \App\Models\Account\Account::whereIn('id', array_unique(array_filter($ids)))->get();
        $before   = $accounts->mapWithKeys(fn ($a) => [$a->id => (float) $a->balance($a->id)]);

        $change();

        foreach ($accounts as $account) {
            $after = (float) $account->balance($account->id);

            if ($after < -0.009 && $after < $before[$account->id] - 0.009) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'amount' => $account->title . ' holds only ' . number_format(max(0, $before[$account->id]), 2) . ', so this change would overdraw it.',
                ]);
            }
        }
    }
}
