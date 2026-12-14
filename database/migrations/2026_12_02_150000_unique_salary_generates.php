<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * ACC-09 of docs/audit-2026-12-02.md — one payroll sheet per employee per month.
 *
 * The generator checked for an existing sheet and then wrote one, so two runs at
 * the same moment could each find none and both write. The database now refuses
 * the second.
 *
 * The table carries `deleted_at`, so a plain unique key on
 * (employee_id, month_id, year_id) would stop a month being generated again
 * after its sheet was removed. `live` is a VIRTUAL column that is 1 while the
 * sheet is not deleted and NULL once it is; a unique key treats every NULL as
 * different, so removed sheets never collide with anything.
 *
 * Needs MariaDB 10.2.3+ / MySQL 5.7+ (indexes on virtual columns).
 */
return new class extends Migration
{
    private const INDEX = 'salary_generates_one_live_sheet';

    public function up(): void
    {
        if (!Schema::hasTable('salary_generates')) {
            return;
        }

        // Refuse to build the key over data that already breaks it, rather than
        // fail half-way with a cryptic duplicate-entry error.
        $dupes = DB::select('SELECT employee_id, month_id, year_id, COUNT(*) AS n FROM salary_generates
            WHERE deleted_at IS NULL GROUP BY employee_id, month_id, year_id HAVING n > 1');
        if ($dupes) {
            throw new RuntimeException('salary_generates already holds more than one live sheet for '
                . count($dupes) . ' employee/month/year combination(s); resolve them first.');
        }

        if (!Schema::hasColumn('salary_generates', 'live')) {
            DB::statement('ALTER TABLE salary_generates ADD COLUMN live TINYINT(1) AS (IF(deleted_at IS NULL, 1, NULL)) VIRTUAL');
        }

        if (!$this->hasIndex()) {
            DB::statement('ALTER TABLE salary_generates ADD UNIQUE INDEX ' . self::INDEX . ' (employee_id, month_id, year_id, live)');
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('salary_generates')) {
            return;
        }

        if ($this->hasIndex()) {
            DB::statement('ALTER TABLE salary_generates DROP INDEX ' . self::INDEX);
        }

        if (Schema::hasColumn('salary_generates', 'live')) {
            DB::statement('ALTER TABLE salary_generates DROP COLUMN live');
        }
    }

    private function hasIndex(): bool
    {
        return (bool) DB::selectOne(
            'SELECT 1 AS x FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = ? AND index_name = ? LIMIT 1',
            ['salary_generates', self::INDEX]
        );
    }
};
