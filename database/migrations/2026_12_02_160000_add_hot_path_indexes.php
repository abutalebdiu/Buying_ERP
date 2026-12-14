<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * DB-04 / PERF-04 of docs/audit-2026-12-02.md — indexes for lookups that ran as full scans.
 *
 * Only columns the code filters or joins on, and only where no existing index
 * already leads with them (service_invoices.customer_id was covered by
 * service_invoices_customer_id_index, so it is not listed).
 * Deliberately NOT every unindexed id column: each index costs a write and space.
 *
 * `permission_role` gets a plain index, not a unique one, so a duplicate row
 * could never make this migration fail; DB-03 owns uniqueness.
 *
 * Idempotent: an index is added only when the table has no index (by name, or by
 * leading columns) that already serves it. down() drops only the indexes named
 * here, and only if they exist.
 */
return new class extends Migration
{
    /** @var array<string, array<int, string>> index name => [table, ...columns] */
    public static function wanted(): array
    {
        return [
            'idx_transaction_histories_module_invoice' => ['transaction_histories', 'module_id', 'module_invoice_id'],
            'idx_attendances_employee_date'            => ['attendances', 'employee_id', 'date'],
            'idx_order_return_details_order_detail'    => ['order_return_details', 'order_detail_id'],
            'idx_order_return_payments_order_return'   => ['order_return_payments', 'order_return_id'],
            'idx_salary_payment_histories_salary_gen'  => ['salary_payment_histories', 'salary_generate_id'],
            'idx_settlements_user'                     => ['settlements', 'user_id'],
            'idx_cheques_transaction_history'          => ['cheques', 'transaction_history_id'],
            'idx_permission_role_role_permission'      => ['permission_role', 'role_id', 'permission_id'],
            'idx_admins_role'                          => ['admins', 'role_id'],
            'idx_support_tickets_user'                 => ['support_tickets', 'user_id'],
            'idx_expenses_order'                       => ['expenses', 'order_id'],
            'idx_tax_deductions_document_party'        => ['tax_deductions', 'document_id', 'party_id'],
        ];
    }

    public function up(): void
    {
        foreach (self::wanted() as $name => $spec) {
            $table   = array_shift($spec);
            $columns = $spec;

            if (!Schema::hasTable($table) || $this->missingColumn($table, $columns) || $this->covered($table, $name, $columns)) {
                continue;
            }

            DB::statement('ALTER TABLE `'.$table.'` ADD INDEX `'.$name.'` (`'.implode('`,`', $columns).'`)');
        }
    }

    public function down(): void
    {
        foreach (self::wanted() as $name => $spec) {
            $table = $spec[0];

            if (Schema::hasTable($table) && $this->indexColumns($table, $name)) {
                DB::statement('ALTER TABLE `'.$table.'` DROP INDEX `'.$name.'`');
            }
        }
    }

    private function missingColumn(string $table, array $columns): bool
    {
        foreach ($columns as $column) {
            if (!Schema::hasColumn($table, $column)) {
                return true;
            }
        }

        return false;
    }

    /** True when an index of that name exists, or another one starts with these columns in order. */
    private function covered(string $table, string $name, array $columns): bool
    {
        foreach ($this->allIndexes($table) as $existing => $cols) {
            if ($existing === $name || array_slice($cols, 0, count($columns)) === $columns) {
                return true;
            }
        }

        return false;
    }

    private function indexColumns(string $table, string $name): array
    {
        return $this->allIndexes($table)[$name] ?? [];
    }

    /** @return array<string, array<int, string>> */
    private function allIndexes(string $table): array
    {
        $rows = DB::select(
            'SELECT INDEX_NAME, COLUMN_NAME FROM information_schema.STATISTICS
              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? ORDER BY INDEX_NAME, SEQ_IN_INDEX',
            [$table]
        );

        $out = [];
        foreach ($rows as $row) {
            $out[$row->INDEX_NAME][] = $row->COLUMN_NAME;
        }

        return $out;
    }
};
