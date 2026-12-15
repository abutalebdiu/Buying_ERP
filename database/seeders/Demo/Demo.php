<?php

namespace Database\Seeders\Demo;

use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Shared helpers for the demo data seeders (php artisan db:seed --class=DemoDataSeeder).
 *
 * The demo story runs from 15 Oct 2026 to 15 Dec 2026 ("today"). Seeders create rows through the Eloquent
 * models wherever a model carries ledger or journal hooks, so the books post themselves exactly as they do
 * when someone uses the screens.
 */
class Demo
{
    public const FROM = '2026-10-15';

    public const TODAY = '2026-12-15';

    /** Password given to every demo staff, employee and portal login. */
    public const PASSWORD = 'Demo@12345';

    /** @var array<string, int|null> */
    private static array $cache = [];

    /** Signs in as the super admin so entry_id, audit and approval hooks work as on screen. */
    public static function boot(): void
    {
        mt_srand(2026);
        Auth::guard('admin')->loginUsingId(1);
        Auth::shouldUse('admin');
        app()->setLocale('en');
        // The audit trail is off in the console by default; the demo story wants it, so the Audit Log page has history.
        config(['audit.console' => true]);
        Carbon::setTestNow();
    }

    /** Runs $fn as if it were $when (a date or datetime) so created_at / updated_at read as the story date. */
    public static function at(string $when, callable $fn)
    {
        $when = strlen($when) <= 10 ? $when . ' ' . sprintf('%02d:%02d:00', mt_rand(9, 17), mt_rand(0, 59)) : $when;
        Carbon::setTestNow(Carbon::parse($when));
        try {
            return $fn();
        } finally {
            Carbon::setTestNow();
        }
    }

    /** A date n days from a base date (Y-m-d). */
    public static function day(string $base, int $days): string
    {
        return Carbon::parse($base)->addDays($days)->toDateString();
    }

    /** Never later than today. */
    public static function upToToday(string $date): string
    {
        return $date > self::TODAY ? self::TODAY : $date;
    }

    /** id of a row found by one column; the lookup is remembered. */
    public static function id(string $table, string $column, $value, bool $must = true): ?int
    {
        $key = "$table.$column=$value";
        if (! array_key_exists($key, self::$cache)) {
            $id = DB::table($table)->where($column, $value)->value('id');
            self::$cache[$key] = $id ? (int) $id : null;
        }
        if ($must && self::$cache[$key] === null) {
            throw new \RuntimeException("Demo seed: no $table row with $column = $value");
        }

        return self::$cache[$key];
    }

    public static function forget(): void
    {
        self::$cache = [];
    }

    /** Insert rows with created_at / updated_at / entry_id filled; returns the id of the last row. */
    public static function put(string $table, array $row): int
    {
        $now = Carbon::now()->toDateTimeString();
        $columns = self::columns($table);
        $row += ['created_at' => $now, 'updated_at' => $now];
        if (in_array('entry_id', $columns, true) && ! array_key_exists('entry_id', $row)) {
            $row['entry_id'] = 1;
        }
        // Tables without timestamp columns (small link tables) take the row as it is.
        $row = array_intersect_key($row, array_flip($columns));

        return (int) DB::table($table)->insertGetId($row);
    }

    /** @var array<string, string[]> */
    private static array $columns = [];

    public static function columns(string $table): array
    {
        return self::$columns[$table] ??= \Illuminate\Support\Facades\Schema::getColumnListing($table);
    }

    public static function pick(array $items)
    {
        return $items[mt_rand(0, count($items) - 1)];
    }

    public static function between(float $a, float $b, int $dec = 2): float
    {
        return round($a + (mt_rand() / mt_getrandmax()) * ($b - $a), $dec);
    }
}
