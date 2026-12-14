<?php

namespace App\Http\Controllers\Admin\Account;

use App\Http\Controllers\Controller;
use App\Lib\CashJournal;
use App\Lib\Journal;
use App\Models\Account\JournalEntry;
use App\Models\Account\LedgerAccount;
use App\Models\Account\ModuleType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * The journal — Step 3 of docs/accounting-plan.md.
 *
 * Reading it is open; writing one by hand is Admin-only (the permission rows
 * for create/store/reverse are granted to role 1 alone). Nothing here edits an
 * entry: a wrong one is reversed, and the pair stays on the books.
 */
class JournalController extends Controller
{
    public function index(Request $request)
    {
        $query = JournalEntry::with('lines.account', 'moduletype')->latest('date')->latest('id');

        if ($from = $request->from) {
            $query->whereDate('date', '>=', $from);
        }

        if ($to = $request->to) {
            $query->whereDate('date', '<=', $to);
        }

        if (in_array($request->status, [JournalEntry::POSTED, JournalEntry::REVERSED, JournalEntry::REVERSAL], true)) {
            $query->where('status', $request->status);
        }

        if ($request->module) {
            $query->where('module_id', $request->module);
        }

        if ($request->account) {
            $query->whereHas('lines', fn ($q) => $q->where('ledger_account_id', $request->account));
        }

        if ($request->manual) {
            $query->where('is_manual', true);
        }

        if ($term = trim((string) $request->search)) {
            $query->where(fn ($q) => $q->where('entry_no', 'like', "%$term%")->orWhere('narration', 'like', "%$term%"));
        }

        // Click-to-sort: the same whitelist rules as the ajax lists (App\Lib\ListSort); this screen is a plain page,
        // so its headers are rewritten after rendering and the script reloads it with ?sort=&dir=.
        $map  = \App\Lib\ListSort::resolve($query, ['Entry' => 'entry_no', 'Date' => 'date', 'Narration' => 'narration', 'Amount' => 'total', 'Status' => 'status']);
        $pick = \App\Lib\ListSort::pick($map, $request->input('sort'), $request->input('dir'));
        if ($pick) {
            \App\Lib\ListSort::apply($query, $map, $pick[0], $pick[1]);
        }

        $html = view('admin.accounts.journal.index', [
            'entries'  => $query->paginate(getPaginate())->withQueryString(),
            'accounts' => LedgerAccount::postable()->orderBy('code')->get(['id', 'code', 'name']),
            'modules'  => ModuleType::orderBy('id')->get(['id', 'name']),
            'totals'   => $this->health(),
            'filters'  => $request->only(['from', 'to', 'status', 'module', 'account', 'manual', 'search']),
        ])->render();

        return response(\App\Lib\ListSort::headers($html, ['map' => $map, 'key' => $pick[0] ?? null, 'dir' => $pick[1] ?? 'asc']));
    }

    public function show(JournalEntry $journal)
    {
        return view('admin.accounts.journal.show', [
            'entry' => $journal->load('lines.account', 'moduletype', 'postedBy', 'reverses', 'reversal', 'year'),
        ]);
    }

    public function create()
    {
        return view('admin.accounts.journal.create', [
            'accounts' => LedgerAccount::postable()->with('parent:id,code,name')->orderBy('code')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'date'                => ['required', 'date', new \App\Rules\OpenFinancialYear],
            'narration'           => 'required|string|max:255',
            'lines'               => 'required|array|min:2',
            'lines.*.account'     => ['nullable', Rule::exists('ledger_accounts', 'id')->where('is_group', 0)],
            'lines.*.debit'       => 'nullable|numeric|min:0|max:99999999999',
            'lines.*.credit'      => 'nullable|numeric|min:0|max:99999999999',
            'lines.*.note'        => 'nullable|string|max:255',
        ], [], ['lines' => 'entry lines']);

        $lines = [];

        foreach ($data['lines'] as $line) {
            $debit  = round((float) ($line['debit'] ?? 0), 2);
            $credit = round((float) ($line['credit'] ?? 0), 2);

            if (empty($line['account']) || ($debit <= 0 && $credit <= 0)) {
                continue;
            }

            if ($debit > 0 && $credit > 0) {
                throw ValidationException::withMessages(['lines' => 'A line is either a debit or a credit, never both.']);
            }

            $lines[] = [
                'account' => (int) $line['account'],
                'debit'   => $debit,
                'credit'  => $credit,
                'note'    => $line['note'] ?? null,
            ];
        }

        if (count($lines) < 2) {
            throw ValidationException::withMessages(['lines' => 'Fill in at least two lines with an account and an amount.']);
        }

        $entry = DB::transaction(fn () => Journal::post('manual', null, [
            'date'      => $data['date'],
            'narration' => $data['narration'],
            'lines'     => $lines,
            'manual'    => true,
        ]));

        return to_route('admin.journal.show', $entry->id)
            ->withNotify([['success', "Journal entry {$entry->entry_no} posted"]]);
    }

    public function reverse(Request $request, JournalEntry $journal)
    {
        $request->validate(['reason' => 'nullable|string|max:200']);

        $reversal = DB::transaction(fn () => Journal::reverse($journal, null, $request->reason ?: 'Reversed by hand.'));

        return to_route('admin.journal.show', $reversal->id)
            ->withNotify([['success', "{$journal->entry_no} reversed by {$reversal->entry_no}"]]);
    }

    // ------------------------------------------------------------------

    /**
     * Is the journal telling the truth?
     *
     * Debits must equal credits overall, every entry must balance on its own,
     * and every cash book row must have its entry. Any of those going wrong is
     * worth saying on the screen rather than discovering in a report.
     */
    private function health(): array
    {
        $sums = DB::table('journal_lines')
            ->selectRaw('COALESCE(SUM(debit), 0) AS debit, COALESCE(SUM(credit), 0) AS credit')->first();

        $unbalanced = DB::table('journal_entries')
            ->leftJoin('journal_lines', 'journal_lines.journal_entry_id', '=', 'journal_entries.id')
            ->groupBy('journal_entries.id')
            ->havingRaw('ABS(COALESCE(SUM(journal_lines.debit), 0) - COALESCE(SUM(journal_lines.credit), 0)) > 0.005')
            ->pluck('journal_entries.id');

        return [
            'entries'  => JournalEntry::count(),
            'debit'    => round((float) ($sums->debit ?? 0), 2),
            'credit'   => round((float) ($sums->credit ?? 0), 2),
            'off'      => round((float) ($sums->debit ?? 0) - (float) ($sums->credit ?? 0), 2),
            'broken'   => $unbalanced->count(),
            'unposted' => count(CashJournal::unposted()),
            'unmapped' => CashJournal::unmappedModules(),
        ];
    }
}
