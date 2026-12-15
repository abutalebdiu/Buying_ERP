<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Backups of the database (design 7.16, plan step S55).
 *
 * The dump is written by PHP itself, so it works on shared hosting (cPanel) where mysqldump or proc_open may be
 * turned off. Each run is logged in backup_logs, read back to check it is whole, and older files beyond the number
 * to keep are removed. The files stay in storage/app/backups/erp, outside the public folder.
 *
 * A copy on the same server does not protect against losing the server, so after each good backup a second copy
 * can be sent elsewhere (FTP/FTPS or S3-compatible storage, see OffsiteBackup); offsite_ok says whether it arrived.
 */
class Backup
{
    public const DIR = 'backups/erp';

    public const SETTINGS = [
        'backup.keep' => ['Backups to keep on the server', ['required', 'integer', 'min:1', 'max:90'], 'number', '14'],
        'backup.auto' => ['Make a backup every night', ['required', 'in:0,1'], 'boolean', '1'],
        'backup.time' => ['Time of the nightly backup (24-hour)', ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'], 'text', '02:00'],
    ];

    public const STAGES = ['running' => 'Running', 'ok' => 'Done and checked', 'failed' => 'Failed'];

    public const TYPES = ['manual' => 'Run by hand', 'scheduled' => 'Nightly'];

    private const END = '-- Dump completed';

    public static function setting(string $key)
    {
        $default = self::SETTINGS[$key][3] ?? null;
        if (! Schema::hasTable('settings')) {
            return $default;
        }
        $v = DB::table('settings')->whereNull('deleted_at')->where('key', $key)->value('value');

        return $v === null || $v === '' ? $default : $v;
    }

    public static function dir(): string
    {
        $dir = storage_path('app/' . self::DIR);
        if (! is_dir($dir)) {
            mkdir($dir, 0750, true);
        }

        return $dir;
    }

    /** Whether the nightly backup should run now: on, past its time, and none made since that time today. */
    public static function due(?Carbon $now = null): bool
    {
        $now ??= now();
        if (self::setting('backup.auto') !== '1') {
            return false;
        }
        [$h, $m] = array_map('intval', explode(':', (string) self::setting('backup.time')));
        $slot = $now->copy()->setTime($h, $m);
        if ($now->lt($slot)) {
            return false;
        }

        return ! DB::table('backup_logs')->whereNull('deleted_at')->where('backup_type', 'scheduled')->where('started_at', '>=', $slot)->exists();
    }

    /**
     * Makes a backup. Returns the backup_logs row.
     */
    public static function run(string $type = 'manual', ?int $by = null): object
    {
        @set_time_limit(900);
        $started = now();
        $id = DB::table('backup_logs')->insertGetId([
            'backup_type' => $type, 'started_at' => $started, 'stage' => 'running', 'offsite_ok' => 0, 'run_by' => $by,
            'status' => 'Active', 'entry_id' => $by, 'created_at' => $started, 'updated_at' => $started,
        ]);
        $name = config('database.connections.' . config('database.default') . '.database') . '-' . $started->format('Ymd-His') . '.sql.gz';
        $file = self::dir() . '/' . $name;
        $part = $file . '.part';

        try {
            self::dump($part);
            $error = self::verify($part);
            if ($error) {
                throw new \RuntimeException($error);
            }
            rename($part, $file);
            DB::table('backup_logs')->where('id', $id)->update([
                'file' => $name, 'size_mb' => round(filesize($file) / 1048576, 3), 'checksum' => hash_file('sha256', $file),
                'finished_at' => now(), 'stage' => 'ok', 'updated_at' => now(),
            ]);
            self::prune();
        } catch (\Throwable $e) {
            @unlink($part);
            DB::table('backup_logs')->where('id', $id)->update([
                'finished_at' => now(), 'stage' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 191), 'updated_at' => now(),
            ]);
        }

        if (DB::table('backup_logs')->where('id', $id)->value('stage') === 'ok' && OffsiteBackup::target() !== 'off') {
            self::sendOffsite($id);
        }

        return DB::table('backup_logs')->where('id', $id)->first();
    }

    /** Sends one checked backup to the second place and notes the outcome on its row. Returns null when it arrived. */
    public static function sendOffsite(int $id): ?string
    {
        $log = DB::table('backup_logs')->where('id', $id)->first();
        $path = $log ? self::path($log) : null;
        if (! $log || $log->stage !== 'ok' || ! $path) {
            return __('This backup file is not on the server any more.');
        }
        if ($log->checksum && hash_file('sha256', $path) !== $log->checksum) {
            $error = __('This backup file has changed since it was made, so it was not sent.');
        } else {
            $error = OffsiteBackup::send($path);
        }
        DB::table('backup_logs')->where('id', $id)->update([
            'offsite_ok' => $error === null ? 1 : 0, 'offsite_at' => now(), 'offsite_target' => OffsiteBackup::target(),
            'offsite_error' => $error === null ? null : mb_substr($error, 0, 191), 'updated_at' => now(),
        ]);

        return $error;
    }

    /** Checks a kept file again: same checksum as when made, and readable to its last line. Null when all is well. */
    public static function check(object $log): ?string
    {
        $path = self::path($log);
        if (! $path) {
            return __('This backup file is not on the server any more.');
        }
        if ($log->checksum && hash_file('sha256', $path) !== $log->checksum) {
            return __('This backup file has changed since it was made.');
        }
        $error = self::verify($path);
        if ($error === null) {
            DB::table('backup_logs')->where('id', $log->id)->update(['checked_at' => now(), 'updated_at' => now()]);
        }

        return $error;
    }

    /** Writes every table (structure and rows) as SQL into a gzip file. */
    public static function dump(string $path): void
    {
        $pdo = DB::connection()->getPdo();
        $gz = gzopen($path, 'wb6');
        if (! $gz) {
            throw new \RuntimeException(__('The backup folder cannot be written to.'));
        }
        $w = fn (string $s) => gzwrite($gz, $s);
        $w('-- Buying ERP backup of ' . DB::connection()->getDatabaseName() . ' made ' . now()->format('Y-m-d H:i:s') . "\n");
        $w("SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n\n");

        $tables = collect(DB::select('SHOW FULL TABLES'))->map(fn ($r) => array_values((array) $r))
            ->filter(fn ($r) => strtoupper($r[1]) === 'BASE TABLE')->map(fn ($r) => $r[0])->values();
        foreach ($tables as $table) {
            $create = array_values((array) DB::selectOne('SHOW CREATE TABLE `' . str_replace('`', '``', $table) . '`'))[1];
            $w("DROP TABLE IF EXISTS `{$table}`;\n{$create};\n");
            $stmt = $pdo->query('SELECT * FROM `' . str_replace('`', '``', $table) . '`');
            $batch = [];
            $cols = null;
            while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
                $cols ??= '`' . implode('`,`', array_keys($row)) . '`';
                $batch[] = '(' . implode(',', array_map(fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), $row)) . ')';
                if (count($batch) >= 200) {
                    $w("INSERT INTO `{$table}` ({$cols}) VALUES\n" . implode(",\n", $batch) . ";\n");
                    $batch = [];
                }
            }
            if ($batch) {
                $w("INSERT INTO `{$table}` ({$cols}) VALUES\n" . implode(",\n", $batch) . ";\n");
            }
            $stmt->closeCursor();
            $w("\n");
        }
        $w("SET FOREIGN_KEY_CHECKS=1;\n" . self::END . ' ' . $tables->count() . " tables\n");
        gzclose($gz);
    }

    /** Reads a backup file back to the end; null when it is whole, else the problem. */
    public static function verify(string $path): ?string
    {
        $gz = @gzopen($path, 'rb');
        if (! $gz) {
            return __('The backup file could not be opened.');
        }
        $tail = '';
        while (! gzeof($gz)) {
            $chunk = gzread($gz, 1 << 20);
            if ($chunk === false) {
                gzclose($gz);

                return __('The backup file is damaged.');
            }
            $tail = substr($tail . $chunk, -200);
        }
        gzclose($gz);

        return str_contains($tail, self::END) ? null : __('The backup file is cut short.');
    }

    /** Removes backup files beyond the number to keep (the newest stay). */
    public static function prune(): int
    {
        $keep = max(1, (int) self::setting('backup.keep'));
        $files = glob(self::dir() . '/*.sql.gz') ?: [];
        rsort($files);
        $gone = 0;
        foreach (array_slice($files, $keep) as $old) {
            if (@unlink($old)) {
                $gone++;
            }
        }

        return $gone;
    }

    /** The full path of a logged backup's file when it is still on the server, else null. */
    public static function path(object $log): ?string
    {
        if (! $log->file || ! preg_match('/^[A-Za-z0-9_\-]+-\d{8}-\d{6}\.sql\.gz$/', $log->file)) {
            return null;
        }
        $p = self::dir() . '/' . $log->file;

        return is_file($p) ? $p : null;
    }
}
