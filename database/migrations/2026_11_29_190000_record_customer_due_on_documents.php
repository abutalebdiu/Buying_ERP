<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * What the customer owed when a quotation or sale order was raised, and what
 * that became with it. Quotations raised earlier have no figure: it was never
 * recorded and is not guessed.
 */
return new class extends Migration
{
    private array $columns = [
        'quotations' => ['previous_due', 'total_due'],
        'orders'     => ['previous_due', 'total_due'],
    ];

    public function up(): void
    {
        foreach ($this->columns as $table => $columns) {
            foreach ($columns as $column) {
                if (Schema::hasTable($table) && !Schema::hasColumn($table, $column)) {
                    Schema::table($table, fn (Blueprint $blueprint) => $blueprint->double($column)->nullable());
                }
            }
        }

        // Orders already recorded their earlier due, so the total follows from it.
        if (Schema::hasColumn('orders', 'total_due')) {
            DB::table('orders')->whereNull('total_due')->whereNotNull('previous_due')
                ->update(['total_due' => DB::raw('ROUND(previous_due + totalamount, 2)')]);
        }
    }

    public function down(): void
    {
        // orders.previous_due predates this migration, so it is left alone.
        foreach (['quotations' => ['previous_due', 'total_due'], 'orders' => ['total_due']] as $table => $columns) {
            foreach ($columns as $column) {
                if (Schema::hasColumn($table, $column)) {
                    Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropColumn($column));
                }
            }
        }
    }
};
