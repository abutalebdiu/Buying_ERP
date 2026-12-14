<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Process\Process;

/**
 * A compressed dump of the database under storage/app/backups/db.
 *
 * This protects against a bad change, not against losing the disk: copy the
 * folder somewhere else (another machine, cloud storage) as well.
 */
class BackupDatabase extends Command
{
    protected $signature = 'db:backup {--keep=30 : how many dumps to keep}';

    protected $description = 'Dump the database to storage/app/backups/db and prune old dumps';

    public function handle(): int
    {
        $db = config('database.connections.' . config('database.default'));

        if (($db['driver'] ?? '') !== 'mysql') {
            $this->error('Only MySQL/MariaDB is supported.');
            return self::FAILURE;
        }

        // set MYSQLDUMP_PATH in .env when mysqldump is not on the PATH
        $binary = config('database.mysqldump') ?: (is_file('C:/xampp/mysql/bin/mysqldump.exe') ? 'C:/xampp/mysql/bin/mysqldump.exe' : 'mysqldump');

        $dir = storage_path('app/backups/db');

        if (!is_dir($dir)) {
            mkdir($dir, 0750, true);
        }

        $file = $dir . '/' . $db['database'] . '-' . date('Ymd-His') . '.sql.gz';
        $part = $file . '.part';
        $gz   = gzopen($part, 'wb6');
        $tail = '';

        $process = new Process(
            [$binary, '--host=' . $db['host'], '--port=' . $db['port'], '--user=' . $db['username'],
                '--single-transaction', '--routines', '--triggers', '--default-character-set=utf8mb4', $db['database']],
            null,
            // the password goes through the environment, not the command line
            filled($db['password']) ? ['MYSQL_PWD' => $db['password']] : null,
        );
        $process->setTimeout(900);
        $process->run(function ($type, $chunk) use ($gz, &$tail) {
            if ($type === Process::OUT) {
                gzwrite($gz, $chunk);
                $tail = substr($tail . $chunk, -200);
            }
        });
        gzclose($gz);

        // mysqldump signs off with this line; without it the dump is cut short
        if (!$process->isSuccessful() || !str_contains($tail, 'Dump completed')) {
            @unlink($part);
            $this->error('Backup failed: ' . trim($process->getErrorOutput()));
            return self::FAILURE;
        }

        rename($part, $file);

        $dumps = glob($dir . '/*.sql.gz');
        rsort($dumps);

        foreach (array_slice($dumps, max(1, (int) $this->option('keep'))) as $old) {
            unlink($old);
        }

        $this->info('Saved ' . $file . ' (' . number_format(filesize($file) / 1024) . ' KB)');

        return self::SUCCESS;
    }
}
