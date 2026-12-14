<?php

namespace App\Console\Commands;

use App\Support\Backup;
use Illuminate\Console\Command;

/**
 * php artisan erp:backup            make a backup now
 * php artisan erp:backup --if-due   the scheduler's call: only when the nightly backup is on and due (design 7.16)
 */
class ErpBackup extends Command
{
    protected $signature = 'erp:backup {--if-due : Only when the nightly backup is on and has not run since its time today}';

    protected $description = 'Back up the database to storage/app/backups/erp, check the file and keep the newest ones';

    public function handle(): int
    {
        if ($this->option('if-due') && ! Backup::due()) {
            return self::SUCCESS;
        }
        $log = Backup::run($this->option('if-due') ? 'scheduled' : 'manual');
        if ($log->stage !== 'ok') {
            $this->error('Backup failed: ' . $log->error);

            return self::FAILURE;
        }
        $this->info("Saved {$log->file} ({$log->size_mb} MB), checked.");

        return self::SUCCESS;
    }
}
