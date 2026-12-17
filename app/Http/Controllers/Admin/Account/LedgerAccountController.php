<?php

namespace App\Http\Controllers\Admin\Account;

use App\Http\Controllers\Controller;
use App\Lib\ChartOfAccounts;
use App\Models\Account\LedgerAccount;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * The chart of accounts — Step 1 of docs/accounting-plan.md.
 *
 * Everything the journal engine will post to is defined here. The screen
 * guards the shape of the chart: a group never takes entries, a child never
 * sits under a different type, and an account in use is never removed.
 */
class LedgerAccountController extends Controller
{
    public function index(Request $request)
    {
        $query = LedgerAccount::query();

        if (in_array($request->type, LedgerAccount::TYPES, true)) {
            $query->where('type', $request->type);
        }

        $rows = LedgerAccount::tree($query);

        if ($term = trim((string) $request->search)) {
            // Keep a match and every parent above it, so the tree still reads.
            $keep = $rows->filter(fn ($r) => stripos($r->name, $term) !== false || stripos($r->code, $term) !== false)
                ->pluck('id')->flip();

            foreach ($rows->reverse() as $row) {
                if ($keep->has($row->id) && $row->parent_id) {
                    $keep->put($row->parent_id, true);
                }
            }

            $rows = $rows->filter(fn ($r) => $keep->has($r->id))->values();
        }

        return view('admin.accounts.ledger.index', [
            // the chart in tree order, a page at a time; the opening totals below are computed over the whole chart
            'rows'    => \App\Lib\PageOf::collection($request, $rows, 100),
            'groups'  => LedgerAccount::where('is_group', true)->orderBy('code')->get(['id', 'code', 'name', 'type']),
            'totals'  => $this->openingTotals(),
            'type'    => $request->type,
            'search'  => $term,
        ] + $this->nextCodes());
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        LedgerAccount::create($data + ['is_system' => false, 'entry_id' => auth('admin')->id()]);

        return back()->withNotify([['success', 'Account added to the chart']]);
    }

    public function update(Request $request, LedgerAccount $ledger)
    {
        $data = $this->validated($request, $ledger);

        if ($ledger->is_system && ($data['type'] !== $ledger->type || (bool) $data['is_group'] !== $ledger->is_group)) {
            throw ValidationException::withMessages(['type' => 'The journal engine needs this account as it is. Only its name and note can change.']);
        }

        if (!$data['is_group'] && $ledger->children()->exists()) {
            throw ValidationException::withMessages(['is_group' => 'This account has accounts under it, so it must stay a group.']);
        }

        if ($data['is_group'] && !$ledger->is_group && $ledger->inUse()) {
            throw ValidationException::withMessages(['is_group' => 'This account is already in use, so it cannot become a group.']);
        }

        $ledger->update($data + ['edit_id' => auth('admin')->id(), 'edit_at' => now()]);

        return back()->withNotify([['success', 'Account updated']]);
    }

    public function destroy(LedgerAccount $ledger)
    {
        if ($ledger->is_system) {
            return back()->withNotify([['error', 'The journal engine needs this account. Make it Inactive instead.']]);
        }

        if ($ledger->inUse()) {
            return back()->withNotify([['error', 'This account is in use. Make it Inactive instead.']]);
        }

        $ledger->delete();

        return back()->withNotify([['success', 'Account removed']]);
    }

    // ------------------------------------------------------------------

    private function validated(Request $request, ?LedgerAccount $ledger = null): array
    {
        $data = $request->validate([
            'code'            => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9\-\.]+$/', Rule::unique('ledger_accounts', 'code')->ignore($ledger?->id)],
            'name'            => 'required|string|min:2|max:100',
            'type'            => ['required', Rule::in(LedgerAccount::TYPES)],
            'subtype'         => 'nullable|string|max:40',
            'parent_id'       => ['nullable', Rule::exists('ledger_accounts', 'id')],
            'is_group'        => 'nullable|boolean',
            'opening_balance' => 'nullable|numeric|min:0|max:99999999999',
            'opening_date'    => 'nullable|date',
            'note'            => 'nullable|string|max:500',
            'status'          => ['required', Rule::in(['Active', 'Inactive'])],
        ], [
            'code.regex' => 'The code may use letters, numbers, dot and dash only.',
        ], ['parent_id' => 'parent account', 'is_group' => 'group']);

        $data['is_group']        = (bool) ($data['is_group'] ?? false);
        $data['opening_balance'] = round((float) ($data['opening_balance'] ?? 0), 2);

        $allowed = LedgerAccount::SUBTYPES[$data['type'] ?? ''];

        if (blank($data['subtype'] ?? null) || !in_array($data['subtype'], $allowed, true)) {
            $data['subtype'] = $allowed[0];
        }

        $data['parent_id'] = $data['parent_id'] ?? null;

        if ($data['parent_id']) {
            $parent = LedgerAccount::findOrFail($data['parent_id']);

            if (!$parent->is_group) {
                throw ValidationException::withMessages(['parent_id' => 'The parent must be a group account.']);
            }

            if ($parent->type !== $data['type']) {
                throw ValidationException::withMessages(['parent_id' => "A {$data['type']} account cannot sit under a {$parent->type} group."]);
            }

            if ($ledger && $this->wouldLoop($ledger, $parent)) {
                throw ValidationException::withMessages(['parent_id' => 'An account cannot sit under itself.']);
            }
        }

        // A group never carries a balance of its own; its children do.
        if ($data['is_group']) {
            $data['opening_balance'] = 0;
        }

        // A cash or bank account's opening lives on its own row, not here.
        if ($ledger && $ledger->accounts()->exists()) {
            unset($data['opening_balance']);
        }

        return $data;
    }

    private function wouldLoop(LedgerAccount $ledger, LedgerAccount $parent): bool
    {
        for ($node = $parent; $node; $node = $node->parent) {
            if ($node->id === $ledger->id) {
                return true;
            }
        }

        return false;
    }

    /**
     * Opening balances by side. Until equity is entered these will not match,
     * which is exactly what the screen needs to say out loud.
     */
    private function openingTotals(): array
    {
        $debit = 0.0;
        $credit = 0.0;

        foreach (LedgerAccount::with('accounts:id,ledger_account_id,opening_balance,status')->where('is_group', false)->get() as $row) {
            $amount = $row->openingBalance();

            if ($amount == 0.0) {
                continue;
            }

            $row->debitNormal() ? $debit += $amount : $credit += $amount;
        }

        return [
            'debit'      => round($debit, 2),
            'credit'     => round($credit, 2),
            'difference' => round($debit - $credit, 2),
            'accounts'   => LedgerAccount::count(),
            'unlinked'   => \App\Models\Account\Account::whereNull('ledger_account_id')->count(),
        ];
    }

    /** A suggested next code under each group, so nobody has to invent one. */
    private function nextCodes(): array
    {
        $next = [];

        foreach (LedgerAccount::where('is_group', true)->pluck('code', 'id') as $id => $code) {
            $used = LedgerAccount::where('parent_id', $id)->max('code');
            $step = str_ends_with($code, '000') ? 100 : 10;

            $next[$id] = (string) (((int) ($used ?: $code)) + $step);
        }

        return ['nextCodes' => $next, 'subtypes' => LedgerAccount::SUBTYPES];
    }
}
