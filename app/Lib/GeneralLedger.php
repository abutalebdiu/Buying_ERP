<?php

namespace App\Lib;

use App\Models\Account\LedgerAccount;
use Illuminate\Support\Facades\DB;

/**
 * Every line posted to one account, with a running balance.
 *
 * Read from the journal with the same sums the trial balance uses, so the
 * opening and closing here are the trial balance's opening and closing for that
 * account. A group account shows the lines of everything under it. The balance
 * is on the account's own side: a minus figure is the unusual side.
 */
class GeneralLedger
{
    public static function build(LedgerAccount $account, string $from, string $to): array
    {
        $from  = substr($from, 0, 10);
        $to    = substr($to, 0, 10);
        $ids   = self::leafIds($account);
        $names = LedgerAccount::get(['id', 'code', 'name'])->keyBy('id');
        $sign  = $account->debitNormal() ? 1 : -1;

        $base = fn () => DB::table('journal_lines AS l')
            ->join('journal_entries AS e', 'e.id', '=', 'l.journal_entry_id')
            ->whereIn('l.ledger_account_id', $ids);

        $opening = round($sign * (float) $base()->where('e.date', '<', $from)
            ->selectRaw('COALESCE(SUM(l.debit - l.credit), 0) AS net')->value('net'), 2);

        $lines = $base()
            ->whereBetween('e.date', [$from, $to])
            ->orderBy('e.date')->orderBy('e.id')->orderBy('l.sort')->orderBy('l.id')
            ->get(['e.id AS entry_id', 'e.entry_no', 'e.date', 'e.narration', 'e.status',
                'l.ledger_account_id', 'l.debit', 'l.credit', 'l.note']);

        // the other side of each entry, in one query
        $others = DB::table('journal_lines')
            ->whereIn('journal_entry_id', $lines->pluck('entry_id')->unique()->all())
            ->get(['journal_entry_id', 'ledger_account_id'])
            ->groupBy('journal_entry_id');

        $balance = $opening;
        $debit   = $credit = 0.0;
        $rows    = [];

        foreach ($lines as $line) {
            $balance = round($balance + $sign * ((float) $line->debit - (float) $line->credit), 2);
            $debit  += (float) $line->debit;
            $credit += (float) $line->credit;

            $rows[] = [
                'entry_id'  => $line->entry_id,
                'entry_no'  => $line->entry_no,
                'date'      => substr((string) $line->date, 0, 10),
                'narration' => $line->note ?: $line->narration,
                'status'    => $line->status,
                'account'   => $names[$line->ledger_account_id ?? ''] ?? null,
                'contra'    => $others->get($line->entry_id, collect())
                    ->pluck('ledger_account_id')->unique()
                    ->reject(fn ($id) => (int) $id === (int) $line->ledger_account_id)
                    ->map(fn ($id) => $names[$id]->name ?? '')->implode(', '),
                'debit'     => round((float) $line->debit, 2),
                'credit'    => round((float) $line->credit, 2),
                'balance'   => $balance,
            ];
        }

        return [
            'account' => $account,
            'from'    => $from,
            'to'      => $to,
            'opening' => $opening,
            'rows'    => $rows,
            'debit'   => round($debit, 2),
            'credit'  => round($credit, 2),
            'closing' => $balance,
        ];
    }

    /** The account itself, or every account under it that can take an entry. */
    public static function leafIds(LedgerAccount $account): array
    {
        $byParent = LedgerAccount::get(['id', 'parent_id'])->groupBy('parent_id');
        $ids      = [];

        $walk = function (int $id) use (&$walk, &$ids, $byParent) {
            $ids[] = $id;

            foreach ($byParent->get($id, collect()) as $child) {
                $walk((int) $child->id);
            }
        };

        $walk((int) $account->id);

        return $ids;
    }
}
