<?php

namespace App\Http\Controllers\Admin\Account;

use Illuminate\Http\Request;
use App\Models\Account\Account;
use App\Http\Controllers\Controller;
use App\Models\Account\PaymentMethod;
use App\Models\Account\TransactionHistory;
use App\Lib\PaymentLedger;
use Illuminate\Support\Facades\DB;


class AccountController extends Controller
{
    use \App\Traits\FiltersRequestInput;

    use \App\Traits\AjaxTable;


    /**
     * Declared once; drives both the PDF and the Excel sheet.
     *
     * Takes the balance map because balance() costs 23 queries per account —
     * an export of every account would otherwise be thousands of queries.
     */
    protected function exportColumns(array $balanceMap = []): array
    {
        return [
            'SL'              => null,
            'Method'          => 'paymentmethod.name',
            'Title'           => 'title',
            'Account Name'    => 'account_name',
            'Account Number'  => 'account_number',
            'Branch'          => 'branch',
            'Routing'         => 'routing',
            'Opening Balance' => fn ($a) => number_format($a->opening_balance, 2),
            'Current Balance' => fn ($a) => number_format($balanceMap[$a->id] ?? $a->balance($a->id), 2),
            'Status'          => 'status',
        ];
    }

    /**
     * Header text => column, for the headers whose cell is a plain column the export map does not name
     * (money held in a closure there). Click-to-sort reads this beside exportColumns(); see App\Lib\ListSort.
     */
    protected function sortableColumns(): array
    {
        return [
            'Opening Balance' => 'opening_balance',
        ];
    }

    public function index(Request $request)
    {
        // paymentmethod is rendered per row; eager-load it instead of one query each.
        $query = Account::active()->with('paymentmethod')->latest();

        $this->applySearch($request, $query, [
            'title', 'account_name', 'account_number', 'branch', 'routing', 'paymentmethod.name',
        ]);
        // accounts has no date column — no date range on this screen.

        if ($request->has('pdf') || $request->has('excel')) {
            $records    = (clone $query)->take(static::$exportCap)->get();
            $balanceMap = Account::balanceMapFor($records->pluck('id')->all());
            $totals     = [
                'Total Opening Balance' => number_format($records->sum('opening_balance'), 2),
                'Total Current Balance' => number_format(array_sum($balanceMap), 2),
            ];

            $footer = [
                'Routing'         => 'Total',
                'Opening Balance' => $totals['Total Opening Balance'],
                'Current Balance' => $totals['Total Current Balance'],
            ];

            if ($file = $this->exportResponse($request, clone $query, $this->exportColumns($balanceMap), 'Account List', $totals, null, $footer)) {
                return $file;
            }
        }

        $data['accounts'] = $this->paginateFor($request, $query);

        // balance() costs 23 queries per account. Compute the whole page at once.
        $data['balanceMap'] = Account::balanceMapFor($data['accounts']->pluck('id')->all());

        // Totals of every account the search matches, not only this page.
        $all = (clone $query)->reorder()->get(['id', 'title', 'opening_balance']);

        $data['totalOpening'] = (float) $all->sum('opening_balance');
        $balances             = Account::balanceMapFor($all->pluck('id')->all());
        $data['totalBalance'] = (float) array_sum($balances);

        // Withheld tax sits in its own accounts and is not money in hand.
        $holding = $all->whereIn('title', \App\Models\Account\TaxDeduction::holdingTitles());

        $data['holdingBalance'] = $holding->isEmpty() ? null : (float) $holding->sum(fn ($a) => $balances[$a->id] ?? 0);

        if ($response = $this->ajaxTable($request, 'admin.accounts.accounts.inc.table', $data)) {
            return $response;
        }

        return view('admin.accounts.accounts.view', $data);
    }


    public function create()
    {
        $data['paymentmethods'] = PaymentMethod::active()->get();
        return view('admin.accounts.accounts.create', $data);
    }

    public function store(Request $request)
    {
        $request->validate([
            'payment_method_id' => 'required|exists:payment_methods,id',
            'title' => 'required',
            'account_name' => 'required|string|max:255',
            'account_number' => 'required|string|max:255',
            'opening_balance' => 'required|numeric|min:0',
            'status' => 'required|in:Pending,Active,Inactive',
            'ledger_account_id' => 'nullable|exists:ledger_accounts,id',
        ]);

        // One unit: the account, its cash book row, its place in the chart, and the opening entry that carries its
        // opening balance. If the books refuse any part of it, none of it is kept.
        DB::transaction(function () use ($request) {
            $account = Account::create(array_merge($this->safeInput($request, ['status']), [
                'entry_id' => auth('admin')->user()->id,
            ]));

            $account->syncOpeningRow();

            // Every account belongs somewhere in the chart; file it if nobody chose. Filing it also puts its opening
            // balance into the opening entry (Account restates that on its own).
            \App\Lib\ChartOfAccounts::linkAccounts();

            PaymentLedger::syncAccounts([$account->id]);
        });

        $notify[] = ['success', 'Account successfully Added'];
        return to_route('admin.account.index')->withNotify($notify);
    }

    public function show(Account $account)
    {
        return view('admin.accounts.accounts.show', compact('account'));
    }

    public function edit(Account $account)
    {
        $data['paymentmethods'] = PaymentMethod::active()->get();
        return view('admin.accounts.accounts.edit', compact('account'), $data);
    }

    public function update(Request $request, Account $account)
    {
        $request->validate([
            'payment_method_id' => 'required|exists:payment_methods,id',
            'title' => 'required',
            'account_name' => 'required|string|max:255',
            'account_number' => 'required|string|max:255',
            // The edit form offers it, and an account's opening balance has to be a sum of money, not a word or a minus.
            'opening_balance' => 'sometimes|required|numeric|min:0',
            'status' => 'required|in:Pending,Active,Inactive',
            'ledger_account_id' => 'nullable|exists:ledger_accounts,id',
        ]);

        DB::transaction(function () use ($request, $account) {
            $account->update(array_merge($this->safeInput($request, ['status']), [
                'edit_id' => auth('admin')->user()->id,
                'edit_at' => now(),
            ]));

            // The opening balance and the status both move the account's balance, and Account has already restated
            // the opening entry. The stored balance, and the cash book's opening row, follow.
            if ($account->wasChanged(['opening_balance', 'status'])) {
                if ($account->wasChanged('opening_balance')) {
                    $account->syncOpeningRow();
                }

                PaymentLedger::syncAccounts([$account->id]);
            }
        });


        $notify[] = ['success', 'Account successfully Updated'];
        return to_route('admin.account.index')->withNotify($notify);
    }

    public function destroy(Account $account)
    {
        // Account refuses to be deleted while anything points at it (ACC-07); say why in the screen's own words.
        try {
            DB::transaction(fn () => $account->delete());
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withNotify([['error', collect($e->errors())->flatten()->implode(' ')]]);
        }

        $notify[] = ['success', "Account deleted successfully"];
        return back()->withNotify($notify);
    }
}
