<?php

namespace Database\Seeders\Demo;

use App\Lib\Reconciliation;
use App\Models\Account\Account;
use App\Models\Account\BankReconciliation;
use App\Models\Finance\BankStatementLine;
use App\Support\Finance;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Bank statements and their reconciliation, written from the account's journal lines AS THEY ARE when the stage runs.
 *
 * What a bank would show for a ledger line:
 *  - an ordinary posting: the same day, amount and reference;
 *  - a cheque: the day it cleared (one not presented yet, or a deposit still in clearing, is not on the statement;
 *    a cheque cancelled before the bank saw it never is; a bounced one shows the deposit and the return);
 *  - nothing for the opening balance and for month-end revaluations, which no bank statement carries.
 * A few real-life differences are added on top by the caller: an item the bank took that the books do not have, and an
 * amount the bank booked differently.
 */
class FinanceBanking
{
    use FinanceKit;

    /**
     * Ledger lines the bank shows between two dates, in statement order.
     *
     * @return array<int, object> jl, entry_id, entry_no, source_type, source_id, on (statement date), narration, out, in, th, cheque
     */
    public function lines(string $key, string $from, string $to): array
    {
        $account = Account::findOrFail($this->acct($key));
        $foreign = $account->currency_id && (int) $account->currency_id !== (int) Finance::baseCurrencyId();
        $rows = DB::table('journal_lines as l')->join('journal_entries as e', 'e.id', '=', 'l.journal_entry_id')
            ->where('l.ledger_account_id', $account->ledger_account_id)->where('e.date', '<=', $to)
            ->whereNotIn('e.source_type', ['opening.balances', 'erp.fxr', 'erp.fxr.back'])
            ->orderBy('e.date')->orderBy('l.id')
            ->get(['l.id as jl', 'l.debit', 'l.credit', 'l.fc_debit', 'l.fc_credit', 'e.id as entry_id', 'e.entry_no', 'e.date', 'e.status', 'e.source_type', 'e.source_id', 'e.narration']);
        $cashIds = $rows->where('source_type', 'cash')->pluck('source_id')->unique()->all();
        $cheques = $cashIds ? DB::table('cheques')->whereIn('transaction_history_id', $cashIds)->get()->keyBy('transaction_history_id') : collect();
        $cash = $cashIds ? DB::table('transaction_histories')->whereIn('id', $cashIds)->get()->keyBy('id') : collect();

        $out = [];
        foreach ($rows as $r) {
            $cheque = $r->source_type === 'cash' ? $cheques->get($r->source_id) : null;
            $on = $r->date;
            if ($cheque) {
                $on = match (true) {
                    $cheque->status === 'Cleared' && $r->status === 'Posted' => substr((string) $cheque->cleared_at, 0, 10),
                    $cheque->status === 'Bounced' && $r->status === 'Reversed' => substr((string) ($cheque->deposited_at ?: $r->date), 0, 10),
                    $cheque->status === 'Bounced' && $r->status === 'Reversal' => substr((string) $cheque->bounced_at, 0, 10),
                    default => null, // not presented, still in clearing, or cancelled: the bank never saw it
                };
            } elseif ($r->status !== 'Posted') {
                $on = null; // a payment taken back with no cheque behind it: the bank never saw either side
            }
            if (! $on || $on < $from || $on > $to) {
                continue;
            }
            $in = $foreign ? (float) $r->fc_debit : (float) $r->debit;
            $outAmount = $foreign ? (float) $r->fc_credit : (float) $r->credit;
            if ($in < 0.005 && $outAmount < 0.005) {
                continue;
            }
            $out[] = (object) [
                'jl' => (int) $r->jl, 'entry_id' => (int) $r->entry_id, 'entry_no' => $r->entry_no, 'source_type' => $r->source_type, 'source_id' => $r->source_id,
                'on' => $on, 'narration' => $r->narration, 'out' => round($outAmount, 2), 'in' => round($in, 2),
                'th' => $r->source_type === 'cash' && $cash->has($r->source_id) ? (int) $r->source_id : null, 'cheque' => $cheque,
            ];
        }
        usort($out, fn ($a, $b) => [$a->on, $a->jl] <=> [$b->on, $b->jl]);

        return $out;
    }

    /**
     * One statement of one account: the reconciliation, the statement's lines, the cash book rows ticked off, and
     * (when asked) the reconciliation closed.
     *
     * Options: note, close (bool), adjust (what the bank balance differs from the books by, added to the statement
     * balance), balance (the statement balance outright), extra [[date, narration, out, in]] (the bank's own items),
     * wrong [journal line id => the amount the bank booked] (lines left unmatched), maker, closer.
     *
     * @return array<string, mixed>
     */
    public function statement(string $key, string $from, string $to, array $o): array
    {
        $account = Account::findOrFail($this->acct($key));
        $lines = $this->lines($key, $from, $to);
        $rec = BankReconciliation::create([
            'account_id' => $account->id, 'statement_date' => $to, 'statement_balance' => 0, 'note' => $o['note'] ?? null, 'entry_id' => auth('admin')->id(),
        ]);

        $wrong = $o['wrong'] ?? [];
        $taken = [];
        $unmatched = [];
        foreach ($lines as $l) {
            $amount = isset($wrong[$l->jl]) ? (float) $wrong[$l->jl] : null;
            $isWrong = $amount !== null;
            $text = ($l->cheque ? 'CHQ ' . $l->cheque->cheque_no . ' - ' : '') . Str::limit((string) $l->narration, 150, '');
            BankStatementLine::create([
                'bank_reconciliation_id' => $rec->id, 'line_on' => $l->on, 'description' => $text,
                'debit' => $isWrong ? ($l->out > 0 ? $amount : 0) : $l->out, 'credit' => $isWrong ? ($l->in > 0 ? $amount : 0) : $l->in,
                'journal_line_id' => $isWrong ? null : $l->jl,
            ]);
            if ($isWrong) {
                $unmatched[] = $text;
            } else {
                $taken[] = $l->jl;
            }
        }
        foreach ($o['extra'] ?? [] as [$date, $text, $out, $in]) {
            BankStatementLine::create(['bank_reconciliation_id' => $rec->id, 'line_on' => $date, 'description' => $text, 'debit' => $out, 'credit' => $in, 'journal_line_id' => null]);
            $unmatched[] = $text;
        }

        // Tick the cash book rows the statement shows. The cash book's opening-balance row and anything not presented stay unticked.
        $ids = collect($lines)->pluck('th')->filter()->unique()->values()->all();
        $ids = DB::table('transaction_histories')->whereIn('id', $ids)->where('account_id', $account->id)->whereNull('reconciliation_id')->pluck('id')->all();
        Reconciliation::tick($rec, $ids);

        // The worksheet counts an account's opening balance twice (as the opening and again as the cash book's own opening row), which only
        // comes right while that row stays unticked. Should the app ever count it once (no drift), the opening row is on the statement too.
        $opening = DB::table('transaction_histories')->where('account_id', $account->id)->where('module_id', 1)->whereNull('reconciliation_id')->whereDate('date', '<=', $to)->pluck('id')->all();
        if ($opening && abs((float) Reconciliation::worksheet($rec->refresh())['drift']) < 0.01) {
            Reconciliation::tick($rec, array_merge($ids, $opening));
        }

        $sheet = Reconciliation::worksheet($rec->refresh());
        $balance = $o['balance'] ?? round($sheet['should_match'] + (float) ($o['adjust'] ?? 0), 2);
        $rec->forceFill(['statement_balance' => $balance])->save();

        $closed = false;
        if (! empty($o['close'])) {
            [$closed] = $this->asAdmin($o['closer'] ?? 'karim', fn () => Reconciliation::close($rec->refresh(), $o['close_note'] ?? null));
            if (! $closed) {
                throw new \RuntimeException('Reconciliation of ' . $key . ' to ' . $to . ' would not close: difference ' . Reconciliation::worksheet($rec->refresh())['difference']);
            }
        }

        return ['rec' => $rec->refresh(), 'lines' => count($lines) + count($o['extra'] ?? []), 'matched' => count($taken), 'unmatched' => $unmatched, 'ticked' => count($ids),
            'difference' => Reconciliation::worksheet($rec)['difference'], 'closed' => $closed];
    }
}
