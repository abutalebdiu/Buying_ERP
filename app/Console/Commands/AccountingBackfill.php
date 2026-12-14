<?php

namespace App\Console\Commands;

use App\Lib\CashJournal;
use App\Lib\DocumentJournal;
use App\Lib\Journal;
use App\Lib\OpeningBalances;
use App\Models\Account\Account;
use App\Models\Account\JournalEntry;
use App\Models\Account\TransactionHistory;
use App\Models\Admin;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Bring the history into the journal — Step 4 of docs/accounting-plan.md.
 *
 *   php artisan accounting:backfill            dry run; says what it would do
 *   php artisan accounting:backfill --apply    does it
 *
 * Three passes, in the order the books need them: the opening balances, then
 * every document, then every row of the cash book. Each entry is keyed on what
 * it came from, so running this again restates rather than duplicates — it is
 * the repair tool as much as the one-off.
 *
 * There is deliberately no `--from`. Posting only part of the history gives a
 * ledger that does not balance, which is worse than none at all.
 */
class AccountingBackfill extends Command
{
    protected $signature = 'accounting:backfill
        {--apply : Write the entries instead of only reporting them}
        {--prune : Also remove entries whose document no longer exists}';

    protected $description = 'Post the journal entries for every opening balance, document and cash book row';

    public function handle(): int
    {
        if (!Journal::installed()) {
            $this->error('The journal tables are not there yet. Run the migrations first.');

            return self::FAILURE;
        }

        // Entries record who posted them; the backfill is the super admin.
        Auth::guard('admin')->login(Admin::find(1));

        $apply = (bool) $this->option('apply');

        $this->line('');
        $this->info($apply ? 'Writing the journal.' : 'Dry run — nothing is written. Add --apply to do it.');
        $this->line('');

        $before = JournalEntry::count();

        if (!$apply) {
            return $this->report();
        }

        DB::transaction(function () {
            $this->line('  Opening balances');
            $entry = OpeningBalances::post();
            $this->line('    ' . ($entry
                ? $entry->entry_no . ' — ' . number_format((float) $entry->total, 2)
                : 'nothing to open with'));

            $this->line('');
            $this->line('  Documents');

            DocumentJournal::rebuild(function (string $source, int $written) {
                $this->line(sprintf('    %-24s %d', $source, $written));
            });

            $this->line('');
            $this->line('  Cash book');
            $walked = 0;

            TransactionHistory::whereNull('deleted_at')->orderBy('date')->orderBy('id')
                ->chunk(300, function ($rows) use (&$walked) {
                    foreach ($rows as $row) {
                        CashJournal::post($row);
                        $walked++;
                    }
                });

            $this->line(sprintf('    %-24s %d', 'rows walked', $walked));

            if ($this->option('prune')) {
                $this->line('');
                $this->line('  Left behind by deleted documents');
                $this->line(sprintf('    %-24s %d', 'entries removed', DocumentJournal::pruneOrphans()));
            }
        });

        $this->line('');
        $this->info('Entries: ' . $before . ' -> ' . JournalEntry::count());

        return $this->report();
    }

    /** What the books look like now, and whether anything is still adrift. */
    private function report(): int
    {
        $built = OpeningBalances::build();
        $this->line('');
        $this->line('  <comment>Opening balances</comment>');
        $this->line(sprintf('    %d account(s) with an opening, capital %s',
            $built['accounts'], number_format(abs($built['capital']), 2)));
        $this->line('    ' . (OpeningBalances::entry() ? 'already posted' : 'not posted yet'));

        $documents = DocumentJournal::pending();
        $cash      = CashJournal::unposted();
        $orphans   = DocumentJournal::orphans();

        $this->line('');
        $this->line('  <comment>Still to post</comment>');
        $this->line('    documents      : ' . count($documents));

        foreach (array_slice($documents, 0, 10) as $line) {
            $this->line('      ' . $line);
        }

        if (count($documents) > 10) {
            $this->line('      … and ' . (count($documents) - 10) . ' more');
        }

        $this->line('    cash book rows : ' . count($cash));

        foreach (array_slice($cash, 0, 10) as [$id, $module, $note]) {
            $this->line("      row #$id (module $module): $note");
        }

        $this->line('    left behind  : ' . count($orphans) . ' (document gone)');

        foreach (array_slice($orphans, 0, 10) as $orphan) {
            $this->line(sprintf('      %s  %s #%d  %s',
                $orphan['entry']->entry_no, $orphan['source'], $orphan['id'],
                number_format((float) $orphan['entry']->total, 2)));
        }

        if ($orphans && !$this->option('prune')) {
            $this->line('      run with --prune --apply to remove them');
        }

        $sums = DB::table('journal_lines')->selectRaw('COALESCE(SUM(debit),0) d, COALESCE(SUM(credit),0) c')->first();
        $off  = round((float) $sums->d - (float) $sums->c, 2);

        $this->line('');
        $this->line('  <comment>The books</comment>');
        $this->line('    entries  : ' . JournalEntry::count());
        $this->line('    debits   : ' . number_format((float) $sums->d, 2));
        $this->line('    credits  : ' . number_format((float) $sums->c, 2));
        $this->line('    out by   : ' . number_format($off, 2));

        $drift = $this->cashDrift();
        $this->line('');
        $this->line('  <comment>Cash: the journal against the accounts</comment>');

        foreach ($drift as $line) {
            $this->line('    ' . $line);
        }

        $ok = abs($off) < Journal::TOLERANCE && !$documents && !$cash && !$orphans;

        $this->line('');

        if ($ok) {
            $this->info('The journal is complete and balanced.');
        } else {
            $this->warn($this->option('apply')
                ? 'Something is still adrift — see above.'
                : 'Run again with --apply to post what is listed.');
        }

        return self::SUCCESS;
    }

    /**
     * Every account's journal movement beside what the account itself says.
     *
     * Only the **cash** entries count on the journal side. `Account::balance()`
     * sums the payment tables, which is cash and nothing else; a ledger account
     * can also carry document accruals, and the tax holding accounts do — an
     * invoice credits `AIT Receivable` for tax billed, and the cash row debits
     * it when the customer actually withholds. Comparing the whole movement
     * against a cash-only balance therefore reported a difference equal to the
     * tax billed but not yet withheld, and called a correct book "OFF".
     */
    private function cashDrift(): array
    {
        $out = [];

        foreach (Account::whereNotNull('ledger_account_id')->get() as $account) {
            $journal = round((float) DB::table('journal_lines')
                ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
                // Cash, plus the one opening entry: an account's opening
                // balance is posted there, not by a cash row, and
                // Account::balance() counts it. Leave it out and every account
                // reads as adrift by exactly its opening balance.
                ->whereIn('journal_entries.source_type', [CashJournal::SOURCE, OpeningBalances::SOURCE])
                ->where('journal_lines.ledger_account_id', $account->ledger_account_id)
                ->selectRaw('COALESCE(SUM(journal_lines.debit - journal_lines.credit), 0) AS net')->value('net'), 2);

            $live = round((float) $account->balance($account->id), 2);
            $mark = abs($journal - $live) < Journal::TOLERANCE ? 'ok  ' : 'OFF ';

            $out[] = sprintf('%s %-34s journal %14s   account %14s',
                $mark, mb_substr((string) $account->title, 0, 34),
                number_format($journal, 2), number_format($live, 2));
        }

        return $out ?: ['no bank account is filed in the chart'];
    }
}
