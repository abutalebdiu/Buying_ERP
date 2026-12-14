<?php

namespace App\Http\Controllers\Admin\Account;

use App\Http\Controllers\Controller;
use App\Lib\Reconciliation;
use App\Models\Account\Account;
use App\Models\Account\BankReconciliation;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Bank reconciliation — Step 5 of docs/service-and-banking-plan.md.
 *
 * The screen is a worksheet: you type what the statement says and tick off the
 * cash book rows it shows. Closing it freezes those rows. The arithmetic and
 * every rule about it live in `App\Lib\Reconciliation`.
 */
class ReconciliationController extends Controller
{
    use \App\Traits\FiltersRequestInput;
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL'                => null,
            'Account'           => 'account.title',
            'Statement Date'    => fn ($r) => $r->statement_date?->format('d M Y'),
            'Statement Balance' => fn ($r) => number_format((float) $r->statement_balance, 2),
            'Books Balance'     => fn ($r) => $r->books_balance === null ? '' : number_format((float) $r->books_balance, 2),
            'Not Presented'     => fn ($r) => $r->unpresented === null ? '' : number_format((float) $r->unpresented, 2),
            'Status'            => fn ($r) => $r->isClosed() ? 'Closed' : 'Open',
            'Closed On'         => fn ($r) => $r->closed_at?->format('d M Y'),
            'Closed By'         => 'closedby.name',
            'Note'              => 'note',
        ];
    }

    public function index(Request $request)
    {
        $query = BankReconciliation::query()
            ->with(['account:id,title', 'closedby:id,name'])
            ->orderByDesc('statement_date')->orderByDesc('id');

        $this->applySearch($request, $query, ['note', 'account.title']);
        $this->applyDateRange($request, $query, 'statement_date');

        if ($request->account_id) {
            $query->where('account_id', $request->account_id);
        }

        if (in_array($request->state, ['open', 'closed'], true)) {
            $request->state === 'open' ? $query->open() : $query->closed();
        }

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Bank Reconciliations')) {
            return $file;
        }

        $data['accounts']        = Account::orderBy('title')->get(['id', 'title', 'status', 'opening_balance']);
        $data['lastAgreed']      = Reconciliation::lastAgreed();
        $data['reconciliations'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.accounts.reconciliations.inc.table', $data)) {
            return $response;
        }

        return view('admin.accounts.reconciliations.view', $data);
    }

    public function create(Request $request)
    {
        return view('admin.accounts.reconciliations.create', [
            'accounts'   => Account::orderBy('title')->get(['id', 'title']),
            'lastAgreed' => Reconciliation::lastAgreed(),
            'accountId'  => $request->account_id,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'account_id'        => 'required|exists:accounts,id',
            'statement_date'    => ['required', 'date', new \App\Rules\OpenFinancialYear],
            'statement_balance' => 'required|numeric',
            'note'              => 'nullable|string|max:500',
        ], [], ['account_id' => 'account', 'statement_balance' => 'statement balance']);

        // One statement per account per date, or two people tick the same rows
        // onto different sheets and neither adds up.
        $clash = BankReconciliation::where('account_id', $request->account_id)
            ->whereDate('statement_date', $request->statement_date)->first();

        if ($clash) {
            return to_route('admin.reconciliation.show', $clash->id)
                ->withNotify([['info', 'That statement date is already open on this account.']]);
        }

        $reconciliation = BankReconciliation::create([
            'account_id'        => $request->account_id,
            'statement_date'    => $request->statement_date,
            'statement_balance' => $request->statement_balance,
            'note'              => $request->note,
            'entry_id'          => auth('admin')->id(),
        ]);

        return to_route('admin.reconciliation.show', $reconciliation->id)
            ->withNotify([['success', 'Tick off every entry the statement shows.']]);
    }

    public function show(BankReconciliation $reconciliation)
    {
        return view('admin.accounts.reconciliations.show', [
            'reconciliation' => $reconciliation->load('account:id,title,status,opening_balance', 'closedby:id,name'),
            'sheet'          => Reconciliation::worksheet($reconciliation),
        ]);
    }

    /** Save the ticks and the statement balance together. */
    public function update(Request $request, BankReconciliation $reconciliation)
    {
        $request->validate([
            'statement_balance' => 'required|numeric',
            'note'              => 'nullable|string|max:500',
            'entries'           => 'nullable|array',
            'entries.*'         => 'integer',
        ], [], ['statement_balance' => 'statement balance']);

        if ($reconciliation->isClosed()) {
            return back()->withNotify([['error', 'That reconciliation is closed. Reopen it before changing anything.']]);
        }

        $reconciliation->forceFill([
            'statement_balance' => $request->statement_balance,
            'note'              => $request->note,
            'edit_id'           => auth('admin')->id(),
            'edit_at'           => now(),
        ])->save();

        [$on, $off] = Reconciliation::tick($reconciliation, (array) $request->input('entries', []));

        $sheet = Reconciliation::worksheet($reconciliation->refresh());

        return back()->withNotify([[
            $sheet['can_close'] ? 'success' : 'info',
            $sheet['can_close']
                ? 'Everything agrees — you can close it now.'
                : 'Saved. The difference is ' . number_format($sheet['difference'], 2) . '.',
        ]]);
    }

    public function close(Request $request, BankReconciliation $reconciliation)
    {
        $request->validate(['note' => 'nullable|string|max:500']);

        [$ok, $message] = Reconciliation::close($reconciliation, $request->note);

        return back()->withNotify([[$ok ? 'success' : 'error', $message]]);
    }

    /** Letting an agreed statement go again is the super admin's decision. */
    public function reopen(BankReconciliation $reconciliation)
    {
        if (auth('admin')->id() !== 1) {
            return back()->withNotify([['error', 'Only the super admin can reopen an agreed reconciliation.']]);
        }

        [$ok, $message] = Reconciliation::reopen($reconciliation);

        return back()->withNotify([[$ok ? 'success' : 'error', $message]]);
    }

    public function destroy(BankReconciliation $reconciliation)
    {
        [$ok, $message] = Reconciliation::discard($reconciliation);

        return $ok
            ? to_route('admin.reconciliation.index')->withNotify([['success', $message]])
            : back()->withNotify([['error', $message]]);
    }
}
