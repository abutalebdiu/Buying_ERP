<?php

namespace App\Console\Commands;

use App\Support\Backup;
use App\Support\OffsiteBackup;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * php artisan erp:backup            make a backup now
 * php artisan erp:backup --if-due   the scheduler's call: only when the nightly backup is on and due (design 7.16)
 *
 * When a second copy is set up and the newest backup did not arrive there (the other server was down, say), the
 * scheduler's call tries it again once an hour for a day, so a short outage does not leave a night without a copy.
 */
class ErpBackup extends Command
{
    protected $signature = 'erp:backup {--if-due : Only when the nightly backup is on and has not run since its time today}';

    protected $description = 'Back up the database to storage/app/backups/erp, check the file and keep the newest ones';

    public function handle(): int
    {
        if ($this->option('if-due') && ! Backup::due()) {
            $this->retryOffsite();

            return self::SUCCESS;
        }
        $log = Backup::run($this->option('if-due') ? 'scheduled' : 'manual');
        if ($log->stage !== 'ok') {
            $this->error('Backup failed: ' . $log->error);

            return self::FAILURE;
        }
        $this->info("Saved {$log->file} ({$log->size_mb} MB), checked.");
        if (OffsiteBackup::target() !== 'off') {
            $log->offsite_ok ? $this->info('Copy sent to ' . OffsiteBackup::target() . '.') : $this->warn('Copy not sent: ' . $log->offsite_error);
        }

        return self::SUCCESS;
    }

    private function retryOffsite(): void
    {
        if (OffsiteBackup::target() === 'off') {
            return;
        }
        $last = DB::table('backup_logs')->whereNull('deleted_at')->where('stage', 'ok')->latest('id')->first();
        if ($last && ! $last->offsite_ok && $last->started_at >= now()->subDay()
            && (! $last->offsite_at || $last->offsite_at <= now()->subHour())) {
            Backup::sendOffsite($last->id);
        }
    }
}
