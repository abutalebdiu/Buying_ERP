<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Go-live check for a cPanel (shared hosting) server: everything the software needs from the server, each with
 * a plain fix. Used by `php artisan erp:go-live-check` and the System Health page. It only reads; it changes nothing.
 * Each check is [group, label, state ('ok' | 'warn' | 'fail'), what was found, how to fix].
 */
class GoLive
{
    /** Extensions Laravel 12 and the packages in composer.json need (PDF, Excel, images, backups). */
    public const EXTENSIONS = ['ctype', 'curl', 'dom', 'fileinfo', 'gd', 'iconv', 'json', 'mbstring', 'openssl',
        'pdo_mysql', 'tokenizer', 'xml', 'xmlwriter', 'zip', 'zlib'];

    public const HEARTBEAT = 'framework/cron-heartbeat';

    /** Written every minute by the schedule (routes/console.php), so the page can tell whether the cron line works. */
    public static function beat(): void
    {
        @file_put_contents(storage_path(self::HEARTBEAT), now()->toIso8601String());
    }

    public static function lastBeat(): ?\Carbon\Carbon
    {
        $file = storage_path(self::HEARTBEAT);
        if (! is_file($file)) {
            return null;
        }
        try {
            return \Carbon\Carbon::parse(trim((string) file_get_contents($file)));
        } catch (\Throwable) {
            return null;
        }
    }

    public static function checks(): array
    {
        $c = [];
        $add = function ($group, $label, $state, $found, $fix = null) use (&$c) {
            $c[] = ['group' => $group, 'label' => $label, 'state' => $state, 'found' => $found, 'fix' => is_array($fix) ? __($fix[0], $fix[1]) : ($fix === null ? null : __($fix))];
        };

        // PHP
        $add('PHP', 'PHP version', version_compare(PHP_VERSION, '8.2.0', '>=') ? 'ok' : 'fail', PHP_VERSION,
            'cPanel > Select PHP Version (or MultiPHP Manager): choose PHP 8.2 or newer.');
        $missing = array_values(array_filter(self::EXTENSIONS, fn ($e) => ! extension_loaded($e)));
        $add('PHP', 'PHP extensions', $missing ? 'fail' : 'ok', $missing ? __('Missing: :list', ['list' => implode(', ', $missing)]) : __('All :n present', ['n' => count(self::EXTENSIONS)]),
            'cPanel > Select PHP Version > Extensions: tick the missing ones.');
        $upload = self::bytes(ini_get('upload_max_filesize'));
        $post = self::bytes(ini_get('post_max_size'));
        $add('PHP', 'Upload size', $upload >= 10 * 1048576 && $post >= 10 * 1048576 ? 'ok' : 'warn',
            'upload_max_filesize ' . ini_get('upload_max_filesize') . ' · post_max_size ' . ini_get('post_max_size'),
            'cPanel > MultiPHP INI Editor: upload_max_filesize 10M and post_max_size 12M or more (photos and scans).');
        $memory = self::bytes(ini_get('memory_limit'));
        $add('PHP', 'Memory limit', $memory < 0 || $memory >= 256 * 1048576 ? 'ok' : 'warn', (string) ini_get('memory_limit'),
            'MultiPHP INI Editor: memory_limit 256M (big PDF and Excel reports).');
        $time = (int) ini_get('max_execution_time');
        $add('PHP', 'Time limit', $time === 0 || $time >= 120 ? 'ok' : 'warn', $time . ' s',
            'MultiPHP INI Editor: max_execution_time 120 or more (backups and long reports).');

        // App settings (.env)
        $env = (string) config('app.env');
        $add('Settings', 'APP_ENV', $env === 'production' ? 'ok' : 'warn', $env, 'In .env set APP_ENV=production.');
        $add('Settings', 'APP_DEBUG', config('app.debug') ? 'fail' : 'ok', config('app.debug') ? 'true' : 'false',
            'In .env set APP_DEBUG=false. With true, an error page shows passwords and keys to anyone.');
        $add('Settings', 'APP_KEY', config('app.key') ? 'ok' : 'fail', config('app.key') ? __('Set') : __('Empty'),
            'Run: php artisan key:generate (once only; changing it later breaks saved secrets).');
        $url = (string) config('app.url');
        $add('Settings', 'APP_URL', str_starts_with($url, 'https://') ? 'ok' : 'warn', $url ?: '-',
            'In .env set APP_URL=https://your-domain (with https). The phone app, camera and portal need https.');
        $add('Settings', 'Mail', in_array(config('mail.default'), ['log', 'array'], true) ? 'warn' : 'ok', (string) config('mail.default'),
            'In .env set MAIL_MAILER=smtp and the cPanel email account details, so report emails and portal mails go out.');
        $queue = (string) config('queue.default');
        $add('Settings', 'Queue', $queue === 'sync' ? 'ok' : 'warn', $queue,
            'QUEUE_CONNECTION=sync is simplest on cPanel. Any other value needs a queue worker.');

        // Folders
        foreach (['storage/app', 'storage/framework/cache', 'storage/framework/sessions', 'storage/framework/views', 'storage/logs', 'bootstrap/cache', 'public/uploads'] as $dir) {
            $path = base_path($dir);
            $add('Folders', $dir, is_dir($path) && is_writable($path) ? 'ok' : 'fail', is_dir($path) ? (is_writable($path) ? __('Writable') : __('Not writable')) : __('Missing'),
                'cPanel > File Manager: create the folder if missing and set permission 755 (775 if your host asks).');
        }
        // Only a web request knows the domain's document root.
        $docRoot = PHP_SAPI === 'cli' ? null : realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''));
        if ($docRoot) {
            $isPublic = $docRoot === realpath(public_path());
            $viaRoot = $docRoot === realpath(base_path()) && is_file(base_path('.htaccess'));
            $add('Folders', 'Web root', $isPublic ? 'ok' : ($viaRoot ? 'warn' : 'fail'), $docRoot,
                $viaRoot ? 'Works through the root .htaccess, but pointing the domain\'s document root to the public folder is safer.'
                    : 'Point the domain\'s document root to the project\'s public folder (cPanel > Domains), so .env and the code stay out of the web.');
        }

        // Database
        try {
            DB::select('select 1');
            $version = (string) (DB::selectOne('select version() as v')->v ?? '');
            $add('Database', 'Connection', 'ok', DB::connection()->getDatabaseName() . ' · ' . $version);
            $pending = self::pendingMigrations();
            $add('Database', 'Migrations', $pending === 0 ? 'ok' : 'fail', $pending === 0 ? __('All run') : __(':n not run yet', ['n' => $pending]),
                'Run: php artisan migrate --force');
            $admins = Schema::hasTable('admins') ? DB::table('admins')->count() : 0;
            $add('Database', 'Admin user', $admins > 0 ? 'ok' : 'fail', __(':n admin users', ['n' => $admins]), 'Run: php artisan erp:create-admin');
        } catch (\Throwable $e) {
            $add('Database', 'Connection', 'fail', __('Cannot connect'), 'Check DB_HOST, DB_DATABASE, DB_USERNAME and DB_PASSWORD in .env (cPanel > MySQL Databases; the user needs ALL PRIVILEGES).');
        }

        // Schedule (cron)
        $beat = self::lastBeat();
        $add('Schedule', 'Cron line', $beat && $beat->gt(now()->subMinutes(5)) ? 'ok' : 'fail',
            $beat ? __('Last ran :t', ['t' => $beat->diffForHumans()]) : __('Never ran on this server'),
            ['cPanel > Cron Jobs, every minute: :line', ['line' => '* * * * * cd ' . base_path() . ' && php artisan schedule:run >> /dev/null 2>&1']]);

        // Backups
        try {
            $last = Schema::hasTable('backup_logs') ? DB::table('backup_logs')->whereNull('deleted_at')->where('stage', 'ok')->orderByDesc('id')->value('started_at') : null;
            $add('Backups', 'Last good backup', $last && \Carbon\Carbon::parse($last)->gt(now()->subDays(2)) ? 'ok' : 'warn',
                $last ? \Carbon\Carbon::parse($last)->diffForHumans() : __('None yet'), 'Backups page: press Back Up Now, and keep Nightly Backup on.');
            $offsite = DB::table('settings')->where('key', 'backup.offsite')->whereNull('deleted_at')->value('value') ?: 'off';
            $add('Backups', 'Copy elsewhere', $offsite === 'off' ? 'warn' : 'ok', $offsite === 'off' ? __('Off') : strtoupper($offsite),
                'Backups page > Copy Elsewhere: FTP/FTPS or S3, then Test Connection. A copy only on this server is lost with the server.');
        } catch (\Throwable) {
            // backup tables come with a later migration; the Migrations line already says so
        }

        return $c;
    }

    public static function summary(array $checks): array
    {
        $count = ['ok' => 0, 'warn' => 0, 'fail' => 0];
        foreach ($checks as $check) {
            $count[$check['state']]++;
        }

        return $count;
    }

    private static function pendingMigrations(): int
    {
        $files = collect(glob(database_path('migrations/*.php')))->map(fn ($f) => basename($f, '.php'));
        $ran = Schema::hasTable('migrations') ? DB::table('migrations')->pluck('migration') : collect();

        return $files->diff($ran)->count();
    }

    /** "10M" / "1G" / "-1" to bytes (-1 = no limit). */
    public static function bytes($value): int
    {
        $value = trim((string) $value);
        if ($value === '' || $value === '-1') {
            return -1;
        }
        $number = (int) $value;

        return match (strtolower(substr($value, -1))) {
            'g' => $number * 1073741824,
            'm' => $number * 1048576,
            'k' => $number * 1024,
            default => $number,
        };
    }
}
