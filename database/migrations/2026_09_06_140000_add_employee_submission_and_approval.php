<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Part A — employees submit documents, an admin approves them.
 *
 * Approval lives in its OWN column rather than reusing `status`, because on
 * `expenses` and `service_invoices` `status` is a payment state
 * (Unpaid/Paid, Generated/Paid/Partial) — writing 'Pending' there would corrupt
 * the payment logic. `quotations` and `requisitions` do have 'Pending' in their
 * status enum, but they use `approval_status` too so every module reads the same
 * way.
 *
 * Also adds `employees.password`: the employee panel authenticates against it.
 * Nullable on purpose — an employee cannot sign in until an admin sets one.
 *
 * ⚠️ Every existing row is backfilled to 'Approved'. Without that, live
 * documents would silently become Pending and drop out of the reports and
 * ledgers that will filter on this column.
 */
return new class extends Migration
{
    /** table => extra submitter/approval columns it still needs */
    private array $targets = [
        'quotations'       => ['employee_id'],
        'requisitions'     => [],                                        // already has employee_id
        'expenses'         => ['employee_id'],
        'service_invoices' => ['employee_id', 'approved_id', 'approved_at'],
    ];

    public function up(): void
    {
        foreach ($this->targets as $table => $extras) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            Schema::table($table, function (Blueprint $t) use ($table, $extras) {
                if (! Schema::hasColumn($table, 'approval_status')) {
                    $t->enum('approval_status', ['Pending', 'Approved', 'Rejected'])
                      ->default('Approved')          // admin-created documents are approved on sight
                      ->after('status');
                }

                foreach ($extras as $column) {
                    if (Schema::hasColumn($table, $column)) {
                        continue;
                    }

                    match ($column) {
                        'employee_id' => $t->unsignedInteger('employee_id')->nullable()->comment('submitting employee, null when an admin created it'),
                        'approved_id' => $t->unsignedInteger('approved_id')->nullable(),
                        'approved_at' => $t->timestamp('approved_at')->nullable(),
                    };
                }
            });

            // Existing rows predate the workflow — they are already live documents.
            DB::table($table)->whereNull('approval_status')->orWhere('approval_status', '')
              ->update(['approval_status' => 'Approved']);

            $index = Schema::hasColumn($table, 'employee_id')
                ? [$table . '_approval_employee_index', ['approval_status', 'employee_id']]
                : [$table . '_approval_status_index', ['approval_status']];

            if (! $this->indexExists($table, $index[0])) {
                Schema::table($table, fn (Blueprint $t) => $t->index($index[1], $index[0]));
            }
        }

        if (Schema::hasTable('employees') && ! Schema::hasColumn('employees', 'password')) {
            Schema::table('employees', function (Blueprint $t) {
                $t->string('password')->nullable()->after('email');
            });
        }
    }

    public function down(): void
    {
        foreach ($this->targets as $table => $extras) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            // dropIndex() only QUEUES the command, so wrapping it in try/catch does
            // nothing — the error surfaces when the blueprint runs and aborts the
            // whole rollback part-way. Check first instead.
            foreach ([$table . '_approval_employee_index', $table . '_approval_status_index'] as $index) {
                if ($this->indexExists($table, $index)) {
                    Schema::table($table, fn (Blueprint $t) => $t->dropIndex($index));
                }
            }

            $drop = array_values(array_filter(
                array_merge(['approval_status'], $extras),
                fn ($column) => Schema::hasColumn($table, $column)
            ));

            if ($drop) {
                Schema::table($table, fn (Blueprint $t) => $t->dropColumn($drop));
            }
        }

        if (Schema::hasTable('employees') && Schema::hasColumn('employees', 'password')) {
            Schema::table('employees', fn (Blueprint $t) => $t->dropColumn('password'));
        }
    }

    private function indexExists(string $table, string $name): bool
    {
        foreach (DB::select("SHOW INDEX FROM `{$table}`") as $row) {
            if ($row->Key_name === $name) {
                return true;
            }
        }

        return false;
    }
};
