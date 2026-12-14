<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * DB-03 of docs/audit-2026-12-02.md — the database refuses what the business
 * needs to be unique, instead of trusting the forms to have checked.
 *
 *   orders.invoice_no, orders.oid          typed / built number of a sales document
 *   service_invoices.invoice_no            'SI0' + id, written by the generator
 *   cheques (account_id, cheque_no, live)  one OPEN cheque per number per account
 *   permission_role (role_id, permission_id)  upgraded from the plain DB-04 index
 *   users.email, users.mobile              customers and suppliers
 *
 * NULL is allowed many times in a unique index, which is exactly what is needed:
 * an order has no `oid` until the row exists, a customer may have no email.
 *
 * `cheques.live` follows the payroll key (2026_12_02_150000): a VIRTUAL column
 * that is 1 while the cheque is still in play (not removed, and Pending or
 * Deposited) and NULL otherwise, so a removed, cancelled, cleared or bounced
 * cheque never blocks its number being written again. It mirrors the rule
 * `Cheques::assertNotDuplicate()` has always applied in code.
 *
 * NOT added, on purpose (see the report): expenses.voucher_no (11 of 12 rows
 * hold '', and one paper voucher can cover several expense lines) and
 * products.code (15 live duplicate groups; the owner has not decided).
 *
 * Idempotent, reversible, and it refuses — touching nothing — when the data
 * already breaks a key. Needs MariaDB 10.2.3+ / MySQL 5.7+.
 */
return new class extends Migration
{
    /** index name => [table, [columns]] ; `live` is the cheque column added below. */
    private function keys(): array
    {
        return [
            'orders_invoice_no_unique'          => ['orders', ['invoice_no']],
            'orders_oid_unique'                 => ['orders', ['oid']],
            'service_invoices_invoice_no_unique' => ['service_invoices', ['invoice_no']],
            'cheques_one_open_number'           => ['cheques', ['account_id', 'cheque_no', 'live']],
            'users_email_unique'                => ['users', ['email']],
            'users_mobile_unique'               => ['users', ['mobile']],
        ];
    }

    private const PERMISSION_INDEX = 'idx_permission_role_role_permission';

    public function up(): void
    {
        // 1. Look at every key's data before changing anything.
        $problems = [];

        foreach ($this->checks() as $label => [$table, $sql]) {
            if (!Schema::hasTable($table)) {
                continue;
            }
            $n = count(DB::select($sql));
            if ($n > 0) {
                $problems[] = "$label ($n duplicate group(s))";
            }
        }

        if ($problems) {
            throw new RuntimeException('Nothing was changed. These keys already hold duplicates and must be resolved first: '
                . implode('; ', $problems) . '.');
        }

        // 2. Build them; if one fails because a duplicate arrived in between,
        //    take back what this run added so nothing is left half-applied.
        $added = [];
        $addedLive = false;

        try {
            if (Schema::hasTable('cheques') && !Schema::hasColumn('cheques', 'live')) {
                DB::statement("ALTER TABLE cheques ADD COLUMN live TINYINT(1) AS (IF(deleted_at IS NULL AND status IN ('Pending','Deposited'), 1, NULL)) VIRTUAL");
                $addedLive = true;
            }

            foreach ($this->keys() as $name => [$table, $cols]) {
                if (!Schema::hasTable($table) || $this->hasIndex($table, $name)) {
                    continue;
                }
                DB::statement("ALTER TABLE `$table` ADD UNIQUE INDEX `$name` (" . implode(', ', array_map(fn ($c) => "`$c`", $cols)) . ')');
                $added[$name] = $table;
            }

            if (Schema::hasTable('permission_role') && !$this->isUnique('permission_role', self::PERMISSION_INDEX)) {
                $had = $this->hasIndex('permission_role', self::PERMISSION_INDEX);
                DB::statement('ALTER TABLE permission_role '
                    . ($had ? 'DROP INDEX `' . self::PERMISSION_INDEX . '`, ' : '')
                    . 'ADD UNIQUE INDEX `' . self::PERMISSION_INDEX . '` (role_id, permission_id)');
            }
        } catch (Throwable $e) {
            foreach ($added as $name => $table) {
                DB::statement("ALTER TABLE `$table` DROP INDEX `$name`");
            }
            if ($addedLive && Schema::hasColumn('cheques', 'live')) {
                DB::statement('ALTER TABLE cheques DROP COLUMN live');
            }

            throw new RuntimeException('A duplicate appeared while the keys were being built, so they were taken back and nothing was changed: '
                . $e->getMessage());
        }
    }

    public function down(): void
    {
        foreach ($this->keys() as $name => [$table, $cols]) {
            if (Schema::hasTable($table) && $this->hasIndex($table, $name)) {
                DB::statement("ALTER TABLE `$table` DROP INDEX `$name`");
            }
        }

        if (Schema::hasTable('cheques') && Schema::hasColumn('cheques', 'live')) {
            DB::statement('ALTER TABLE cheques DROP COLUMN live');
        }

        // Back to the plain index DB-04 created.
        if (Schema::hasTable('permission_role') && $this->isUnique('permission_role', self::PERMISSION_INDEX)) {
            DB::statement('ALTER TABLE permission_role DROP INDEX `' . self::PERMISSION_INDEX . '`, '
                . 'ADD INDEX `' . self::PERMISSION_INDEX . '` (role_id, permission_id)');
        }
    }

    /** label => [table, SQL returning one row per duplicate group] */
    private function checks(): array
    {
        $dup = fn (string $t, string $cols, string $where = '1=1') =>
            "SELECT $cols, COUNT(*) n FROM `$t` WHERE $where GROUP BY $cols HAVING n > 1";

        return [
            'orders.invoice_no'         => ['orders', $dup('orders', 'invoice_no', 'invoice_no IS NOT NULL')],
            'orders.oid'                => ['orders', $dup('orders', 'oid', 'oid IS NOT NULL')],
            'service_invoices.invoice_no' => ['service_invoices', $dup('service_invoices', 'invoice_no', 'invoice_no IS NOT NULL')],
            'cheques (account, number) among open cheques' => ['cheques',
                $dup('cheques', 'account_id, cheque_no', "account_id IS NOT NULL AND deleted_at IS NULL AND status IN ('Pending','Deposited')")],
            'permission_role (role, permission)' => ['permission_role', $dup('permission_role', 'role_id, permission_id')],
            'users.email'               => ['users', $dup('users', 'email', 'email IS NOT NULL')],
            'users.mobile'              => ['users', $dup('users', 'mobile', 'mobile IS NOT NULL')],
        ];
    }

    private function hasIndex(string $table, string $name): bool
    {
        return (bool) DB::selectOne(
            'SELECT 1 AS x FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = ? AND index_name = ? LIMIT 1',
            [$table, $name]
        );
    }

    private function isUnique(string $table, string $name): bool
    {
        $row = DB::selectOne(
            'SELECT non_unique AS nu FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = ? AND index_name = ? LIMIT 1',
            [$table, $name]
        );

        return $row && (int) $row->nu === 0;
    }
};
