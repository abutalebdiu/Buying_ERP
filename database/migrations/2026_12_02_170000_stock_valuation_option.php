<?php

use App\Lib\ChartOfAccounts;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * ACC-03: how returns, damage and adjustments are valued is an option the admin controls.
 *
 *  - general_settings.stock_valuation_basis: 'fifo' (default) or 'purchase_price', the rate offered when none is typed.
 *  - product_damages / product_stocks: `unit_cost` (the rate per unit, resolved ONCE when the row is written) and
 *    `inventory_cost` (what FIFO actually took from the layers, a total, also fixed when the row is written).
 *  - purchase_returns.inventory_cost: the FIFO cost of the goods sent back, a TOTAL on the document. It is on the
 *    header rather than the lines because the journal posts one entry per return and the lines are deleted and
 *    re-created on every edit; the per-line figures are worked out by the replay, the header keeps their sum.
 *
 * Every column is nullable: NULL means "written before this existed" and keeps the old entry exactly.
 * DECIMAL(20,4) because a rate may legitimately have four places.
 * Also adds the system account 6460 Stock Valuation Variance, which takes the difference between a rate-based
 * value and the FIFO cost, so Inventory always moves by what FIFO carries.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('general_settings', 'stock_valuation_basis')) {
            Schema::table('general_settings', function (Blueprint $table) {
                $table->enum('stock_valuation_basis', ['fifo', 'purchase_price'])->default('fifo');
            });
        }

        foreach (['product_damages' => ['unit_cost', 'inventory_cost'], 'product_stocks' => ['unit_cost', 'inventory_cost'], 'purchase_returns' => ['inventory_cost']] as $name => $columns) {
            foreach ($columns as $column) {
                if (!Schema::hasColumn($name, $column)) {
                    Schema::table($name, function (Blueprint $table) use ($column) {
                        $table->decimal($column, 20, 4)->nullable();
                    });
                }
            }
        }

        ChartOfAccounts::sync();
    }

    public function down(): void
    {
        foreach (['product_damages' => ['unit_cost', 'inventory_cost'], 'product_stocks' => ['unit_cost', 'inventory_cost'], 'purchase_returns' => ['inventory_cost']] as $name => $columns) {
            foreach ($columns as $column) {
                if (Schema::hasColumn($name, $column)) {
                    Schema::table($name, fn (Blueprint $table) => $table->dropColumn($column));
                }
            }
        }

        if (Schema::hasColumn('general_settings', 'stock_valuation_basis')) {
            Schema::table('general_settings', fn (Blueprint $table) => $table->dropColumn('stock_valuation_basis'));
        }

        // Only while nothing has been posted to it.
        $id = DB::table('ledger_accounts')->where('code', ChartOfAccounts::STOCK_VARIANCE)->value('id');

        if ($id && !DB::table('journal_lines')->where('ledger_account_id', $id)->exists()) {
            DB::table('ledger_accounts')->where('id', $id)->delete();
        }
    }
};
