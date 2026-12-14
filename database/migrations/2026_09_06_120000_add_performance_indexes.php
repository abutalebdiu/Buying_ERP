<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Secondary indexes for the columns this application actually filters, joins
 * and aggregates on.
 *
 * Before this migration every one of these tables had exactly one index — the
 * primary key. Three concrete consequences:
 *
 *   1. Account::balance() sums 22 separate tables by `account_id`, each one a
 *      full table scan.
 *   2. Product::getstock() / stockMapFor() aggregate five tables by
 *      `product_id`, likewise scanning.
 *   3. Every list screen filters on `date` / `status` / a foreign key, so each
 *      filter scanned the whole table.
 *
 * The tables are nearly empty today, so this is preventive: it costs nothing
 * now and avoids a rewrite once real volume arrives. Indexes are added only
 * where the column exists and is not already indexed, so this is safe to
 * re-run and safe on a database whose schema drifted from the migrations
 * (36 tables here have no create-migration at all).
 *
 * On a large production table ADD INDEX briefly locks writes — run it in a
 * quiet window.
 */
return new class extends Migration
{
    /**
     * table => list of indexes. A string is a single-column index,
     * an array is a composite.
     */
    private function indexes(): array
    {
        return [
            // --- Account::balance() aggregates: WHERE account_id = ? -------
            'order_payments'                => ['account_id', 'order_id', 'customer_id', 'date'],
            'order_return_payments'         => ['account_id'],
            'order_supplier_payments'       => ['account_id', 'purchase_id', 'supplier_id', 'date'],
            'purchase_return_payments'      => ['account_id'],
            'deposits'                      => ['account_id', 'date'],
            'withdrawals'                   => ['account_id', 'date'],
            'account_transfers'             => ['account_id', 'from_account_id', 'date'],
            'expense_payment_histories'     => ['account_id', 'expense_id'],
            'salary_advances'               => ['account_id', 'employee_id'],
            'salary_payment_histories'      => ['account_id', 'employee_id'],
            'loans'                         => ['account_id', 'employee_id'],
            'customer_advances'             => ['account_id', 'customer_id'],
            'supplier_advances'             => ['account_id', 'supplier_id'],
            'customer_due_payments'         => ['account_id', 'customer_id'],
            'supplier_due_payments'         => ['account_id', 'supplier_id'],
            'service_invoice_payments'      => ['account_id', 'service_invoice_id', 'customer_id'],
            'conveyance_allowance_payments' => ['account_id', 'employee_id'],
            'official_loan_payments'        => ['account_id'],
            'customer_loan_payments'        => ['account_id'],
            // these two are filtered by type as well as account
            'settlements'                   => [['account_id', 'type']],
            'deposit_cash_advances'         => [['account_id', 'type']],
            'return_cash_advances'          => ['account_id'],

            // --- Product stock aggregates: WHERE product_id IN (...) ------
            'order_details'                 => ['product_id', 'order_id'],
            'purchase_details'              => ['product_id', 'purchase_id'],
            'product_damages'               => ['product_id'],
            // stockMapFor() filters product_id + type + status together
            'product_stocks'                => [['product_id', 'type', 'status']],

            // --- List screen filters --------------------------------------
            'products'                      => ['status', 'product_category_id', 'product_brand_id'],
            'orders'                        => ['customer_id', ['status', 'date']],
            'quotations'                    => ['customer_id', ['status', 'date']],
            'requisitions'                  => ['employee_id', ['status', 'date']],
            'expenses'                      => ['category_id', ['status', 'date']],
            'purchses'                      => ['supplier_id', ['status', 'date']],
            'transaction_histories'         => ['account_id', 'client_id', 'module_id', 'date'],
            // users.type = 'customer' / 'supplier' is filtered on nearly every screen
            'users'                         => [['type', 'status']],
            'employees'                     => ['status', 'department_id'],
            'service_invoices'              => ['customer_id', 'status'],
            'accounts'                      => ['status'],

            // --- Detail tables, always fetched by their parent ------------
            'quotation_details'             => ['quotation_id', 'product_id'],
            'requisition_details'           => ['requisition_id', 'product_id'],
            'expense_details'               => ['expense_id'],
            'order_return_details'          => ['order_return_id', 'product_id'],
            'purchase_return_details'       => ['purchase_return_id', 'product_id'],
            'order_returns'                 => ['order_id', 'customer_id'],
            'purchase_returns'              => ['purchase_id', 'supplier_id'],
        ];
    }

    public function up(): void
    {
        foreach ($this->indexes() as $table => $definitions) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            foreach ($definitions as $definition) {
                $columns = (array) $definition;

                // Skip anything whose columns don't all exist on this schema.
                foreach ($columns as $column) {
                    if (! Schema::hasColumn($table, $column)) {
                        continue 2;
                    }
                }

                if ($this->indexExists($table, $columns)) {
                    continue;
                }

                Schema::table($table, function (Blueprint $blueprint) use ($columns) {
                    $blueprint->index($columns);
                });
            }
        }
    }

    public function down(): void
    {
        foreach ($this->indexes() as $table => $definitions) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            foreach ($definitions as $definition) {
                $columns = (array) $definition;
                $name    = $table . '_' . implode('_', $columns) . '_index';

                if (! $this->namedIndexExists($table, $name)) {
                    continue;
                }

                Schema::table($table, function (Blueprint $blueprint) use ($name) {
                    $blueprint->dropIndex($name);
                });
            }
        }
    }

    /**
     * True when an index already starts with exactly these columns, in order.
     * Avoids creating a duplicate of an index that is already usable.
     */
    private function indexExists(string $table, array $columns): bool
    {
        $existing = [];

        foreach (DB::select("SHOW INDEX FROM `{$table}`") as $row) {
            $existing[$row->Key_name][(int) $row->Seq_in_index] = $row->Column_name;
        }

        foreach ($existing as $indexColumns) {
            ksort($indexColumns);
            if (array_slice(array_values($indexColumns), 0, count($columns)) === $columns) {
                return true;
            }
        }

        return false;
    }

    private function namedIndexExists(string $table, string $name): bool
    {
        foreach (DB::select("SHOW INDEX FROM `{$table}`") as $row) {
            if ($row->Key_name === $name) {
                return true;
            }
        }

        return false;
    }
};
