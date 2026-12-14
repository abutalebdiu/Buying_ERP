<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\Account\BankReconciliation;
use App\Models\Finance\BankStatementLine;
use App\Support\Finance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Bank statement lines against the ledger (design 7.13): each line of the bank's statement is matched to one
 * journal line on the bank account's ledger, of the same amount and side, within a few days. A foreign account's statement is matched on the foreign amount. This covers what
 * posts straight to the journal (export money, commission, BTB and loans) as well as the old cash book.
 */
class StatementMatchController extends Controller
{
    /** Journal lines on the account's ledger that a statement line could be: same amount, the bank's side, not taken. */
    public static function candidates(BankReconciliation $rec, object $line, ?int $days = null)
    {
        $account = DB::table('accounts')->where('id', $rec->account_id)->first(['ledger_account_id', 'currency_id']);
        $ledger = $account?->ledger_account_id;
        if (! $ledger) {
            return collect();
        }
        // Money into the bank is a debit on the bank's ledger; money out is a credit.
        $col = (float) $line->credit > 0 ? 'debit' : 'credit';
        $amount = (float) $line->credit > 0 ? (float) $line->credit : (float) $line->debit;
        // A dollar (or other foreign) account's statement is in its own currency: match the foreign amount.
        $foreign = $account->currency_id && (int) $account->currency_id !== (int) Finance::baseCurrencyId();
        $taken = DB::table('bank_statement_lines')->whereNotNull('journal_line_id')->where('id', '!=', $line->id)->pluck('journal_line_id');

        return DB::table('journal_lines as l')->join('journal_entries as e', 'e.id', '=', 'l.journal_entry_id')
            ->where('l.ledger_account_id', $ledger)
            ->when($foreign, fn ($q) => $q->where('l.currency_id', $account->currency_id)->whereRaw("round(l.fc_$col, 2) = ?", [round($amount, 2)]),
                fn ($q) => $q->where("l.$col", round($amount, 2)))
            ->where('e.date', '<=', $rec->statement_date)->whereNotIn('l.id', $taken)
            ->when($days !== null, fn ($q) => $q->whereBetween('e.date', [date('Y-m-d', strtotime($line->line_on." -$days days")), date('Y-m-d', strtotime($line->line_on." +$days days"))]))
            ->orderByRaw('abs(datediff(e.date, ?))', [$line->line_on])->orderBy('l.id')
            ->get(['l.id', 'e.entry_no', 'e.date', 'e.narration', 'l.debit', 'l.credit', 'l.fc_debit', 'l.fc_credit']);
    }

    public function match(Request $request, BankReconciliation $reconciliation)
    {
        if ($reconciliation->isClosed()) {
            return back()->withNotify([['error', __('That reconciliation is closed. Reopen it before changing anything.')]]);
        }
        $request->validate([
            'statement_line_id' => ['nullable', 'integer'],
            'journal_line_id' => ['nullable', 'integer', 'required_with:statement_line_id'],
        ], [], ['journal_line_id' => __('ledger line')]);

        // One line by hand.
        if ($request->filled('statement_line_id')) {
            $line = BankStatementLine::where('bank_reconciliation_id', $reconciliation->id)->findOrFail($request->statement_line_id);
            $ok = self::candidates($reconciliation, $line)->firstWhere('id', (int) $request->journal_line_id);
            if (! $ok) {
                return back()->withErrors(['journal_line_id' => __('That ledger line is not on this bank account for the same amount and side, or it is matched already.')]);
            }
            $line->journal_line_id = $ok->id;
            $line->save();

            return back()->withNotify([['success', __('Matched to :e.', ['e' => $ok->entry_no])]]);
        }

        // Every open line: the nearest ledger line of the same amount within the setting's days.
        $days = (int) Finance::setting('finance.match_days');
        $matched = 0;
        foreach (BankStatementLine::where('bank_reconciliation_id', $reconciliation->id)->whereNull('journal_line_id')->orderBy('line_on')->get() as $line) {
            $hit = self::candidates($reconciliation, $line, $days)->first();
            if ($hit) {
                $line->journal_line_id = $hit->id;
                $line->save();
                $matched++;
            }
        }
        $open = BankStatementLine::where('bank_reconciliation_id', $reconciliation->id)->whereNull('journal_line_id')->count();

        return back()->withNotify([[$open ? 'info' : 'success', __(':m matched, :o still open.', ['m' => $matched, 'o' => $open])]]);
    }

    public function unmatch($line)
    {
        $line = BankStatementLine::findOrFail($line);
        $rec = BankReconciliation::find($line->bank_reconciliation_id);
        if ($rec && $rec->isClosed()) {
            return back()->withNotify([['error', __('That reconciliation is closed. Reopen it before changing anything.')]]);
        }
        $line->journal_line_id = null;
        $line->save();

        return back()->withNotify([['success', __('The match is taken off.')]]);
    }
}
