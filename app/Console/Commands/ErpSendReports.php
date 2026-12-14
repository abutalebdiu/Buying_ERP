<?php

namespace App\Console\Commands;

use App\Support\Board;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * php artisan erp:send-reports   sends every report schedule that is due now (design 7.16).
 * The scheduler calls it every five minutes; a schedule goes out once per day, week or month at its time.
 */
class ErpSendReports extends Command
{
    protected $signature = 'erp:send-reports';

    protected $description = 'Email the scheduled reports that are due';

    public function handle(): int
    {
        $n = 0;
        foreach (DB::table('report_schedules')->whereNull('deleted_at')->where('status', 'Active')->orderBy('id')->get() as $s) {
            if (! Board::isDue($s)) {
                continue;
            }
            [$sent, $error] = Board::send($s);
            $n++;
            $this->line(sprintf('%s: sent to %d%s', $s->name ?: $s->report_code, $sent, $error ? ' (problem: ' . $error . ')' : ''));
        }
        $this->info($n ? "{$n} report(s) handled." : 'Nothing due.');

        return self::SUCCESS;
    }
}
