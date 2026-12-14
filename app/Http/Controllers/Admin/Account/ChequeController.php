<?php

namespace App\Http\Controllers\Admin\Account;

use App\Http\Controllers\Controller;
use App\Lib\Cheques;
use App\Models\Account\Account;
use App\Models\Account\Cheque;
use Illuminate\Http\Request;

/**
 * The cheque register — Step 4 of docs/service-and-banking-plan.md.
 *
 * Cheques are never typed in here: a cheque comes into being on the money form
 * that recorded its payment. What this screen does is move one along — into the
 * bank, cleared, bounced or cancelled — and show what is still sitting
 * uncleared, which is the figure Step 5's reconciliation has to explain.
 *
 * Nothing here changes an account balance. Bouncing is the one exception, and
 * even then it is the *payment* that is reversed, by deleting it through its
 * own model; see `App\Lib\Cheques::bounce()`.
 */
class ChequeController extends Controller
{
    use \App\Traits\FiltersRequestInput;
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL'          => null,
            'Cheque No'   => 'cheque_no',
            'Cheque Date' => fn ($c) => $c->cheque_date?->format('d M Y'),
            'Bank'        => 'bank_name',
            'In / Out'    => fn ($c) => $c->direction === 'out' ? 'Out' : 'In',
            'Party'       => fn ($c) => $c->partyName(),
            'For'         => fn ($c) => $c->moduletype?->name,
            'Account'     => 'account.title',
            'Amount'      => fn ($c) => number_format((float) $c->amount, 2),
            'Status'      => 'status',
            'Decided On'  => fn ($c) => optional($c->cleared_at ?: $c->bounced_at)?->format('d M Y'),
            'Note'        => 'note',
        ];
    }

    /**
     * Header text => column, for the headers whose cell is a plain column the export map does not name
     * (money held in a closure there). Click-to-sort reads this beside exportColumns(); see App\Lib\ListSort.
     */
    protected function sortableColumns(): array
    {
        return [
            'Cheque' => 'cheque_no',
            'Date' => 'cheque_date',
            'In / Out' => 'direction',
            'For' => 'moduletype.name',
            'Amount' => 'amount',
        ];
    }

    public function index(Request $request)
    {
        $query = Cheque::query()
            ->with(['account:id,title', 'moduletype:id,name', 'customer:id,name,company_name', 'employee:id,name'])
            ->orderByRaw("FIELD(status, 'Pending', 'Deposited', 'Bounced', 'Cleared', 'Cancelled')")
            ->orderBy('cheque_date')
            ->orderByDesc('id');

        $this->applySearch($request, $query, ['cheque_no', 'bank_name', 'note']);
        $this->applyDateRange($request, $query, 'cheque_date');

        foreach (['status' => Cheque::STATUSES, 'direction' => ['in', 'out']] as $field => $allowed) {
            if (in_array($request->input($field), $allowed, true)) {
                $query->where($field, $request->input($field));
            }
        }

        if ($request->account_id) {
            $query->where('account_id', $request->account_id);
        }

        // One tick-box that answers "what has the bank not dealt with yet?".
        if ($request->boolean('open_only')) {
            $query->open();
        }

        if ($request->boolean('awaiting_reversal')) {
            $query->awaitingReversal();
        }

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Cheque Register')) {
            return $file;
        }

        $data['totalAmount'] = (clone $query)->reorder()->sum('amount');
        $data['summary']     = Cheques::summary();
        $data['accounts']    = Account::orderBy('title')->get(['id', 'title']);
        $data['cheques']     = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.accounts.cheques.inc.table', $data)) {
            return $response;
        }

        return view('admin.accounts.cheques.view', $data);
    }

    public function show(Cheque $cheque)
    {
        return view('admin.accounts.cheques.show', [
            'cheque'     => $cheque->load(['account:id,title', 'moduletype:id,name', 'ledger',
                'customer:id,name,company_name', 'employee:id,name', 'entryuser:id,name', 'edituser:id,name']),
            'reversible' => array_key_exists((int) $cheque->module_id, Cheques::REVERSIBLE),
            'screen'     => Cheques::SCREEN[(int) $cheque->module_id] ?? null,
        ]);
    }

    public function deposit(Request $request, Cheque $cheque)
    {
        return $this->act($request, $cheque, 'deposit');
    }

    public function clear(Request $request, Cheque $cheque)
    {
        return $this->act($request, $cheque, 'clear');
    }

    public function bounce(Request $request, Cheque $cheque)
    {
        return $this->act($request, $cheque, 'bounce');
    }

    public function cancel(Request $request, Cheque $cheque)
    {
        return $this->act($request, $cheque, 'cancel');
    }

    /** Putting a wrongly decided cheque back in play. Super admin only. */
    public function reopen(Request $request, Cheque $cheque)
    {
        if (auth('admin')->id() !== 1) {
            return back()->withNotify([['error', 'Only the super admin can reopen a decided cheque.']]);
        }

        return $this->act($request, $cheque, 'reopen');
    }

    /** The payment behind a bounce was removed by hand; stop asking. */
    public function settled(Cheque $cheque)
    {
        [$ok, $message] = Cheques::settled($cheque);

        return back()->withNotify([[$ok ? 'success' : 'error', $message]]);
    }

    private function act(Request $request, Cheque $cheque, string $action)
    {
        $request->validate(['note' => 'nullable|string|max:255']);

        [$ok, $message] = Cheques::act($cheque, $action, $request->note);

        return back()->withNotify([[$ok ? 'success' : 'error', $message]]);
    }
}
