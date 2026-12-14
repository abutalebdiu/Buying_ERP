<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * What the purchase screens need to work like the sales ones.
 *
 * Columns only: no stored amount, due or payment status is rewritten here.
 * `php docs/tools/recalculate_purchases.php` reports (and with --apply fixes)
 * purchases whose stored figures disagree with their payment rows.
 */
return new class extends Migration
{
    private array $doubles = [
        'purchses'         => ['return_amount', 'due_adjusted'],
        'purchase_returns' => ['discount_amount', 'ait_amount', 'vat_amount', 'transport_amount'],
    ];

    private array $texts = [
        'purchses'         => ['note', 'terms'],
        'purchase_details' => ['note'],
    ];

    public function up(): void
    {
        foreach (['double' => $this->doubles, 'text' => $this->texts] as $type => $tables) {
            foreach ($tables as $table => $columns) {
                foreach ($columns as $column) {
                    if (Schema::hasTable($table) && !Schema::hasColumn($table, $column)) {
                        Schema::table($table, function (Blueprint $blueprint) use ($type, $column) {
                            $type === 'double'
                                ? $blueprint->double($column)->default(0)
                                : $blueprint->text($column)->nullable();
                        });
                    }
                }
            }
        }

        // Purchases accept fractional quantities, so a return has to as well.
        if (Schema::hasColumn('purchase_return_details', 'qty')) {
            Schema::table('purchase_return_details', fn (Blueprint $table) => $table->double('qty')->nullable()->change());
        }

        $this->linkStockLog();
    }

    /** Ties each "purchase" stock log row to its line, so edits can follow it. */
    private function linkStockLog(): void
    {
        if (!Schema::hasTable('product_stocks') || Schema::hasColumn('product_stocks', 'purchase_detail_id')) {
            return;
        }

        Schema::table('product_stocks', fn (Blueprint $table) => $table->unsignedBigInteger('purchase_detail_id')->nullable()->index());

        $taken = [];

        foreach (DB::table('purchase_details')->orderBy('id')->get() as $line) {
            // Written in the same request as the line, with the same product and quantity.
            $row = DB::table('product_stocks')
                ->where('type', 'purchase')
                ->where('product_id', $line->product_id)
                ->where('qty', $line->qty)
                ->where('created_at', $line->created_at)
                ->whereNotIn('id', $taken)
                ->orderBy('id')
                ->value('id');

            if ($row) {
                DB::table('product_stocks')->where('id', $row)->update(['purchase_detail_id' => $line->id]);
                $taken[] = $row;
            }
        }
    }

    public function down(): void
    {
        foreach ([$this->doubles, $this->texts] as $tables) {
            foreach ($tables as $table => $columns) {
                foreach ($columns as $column) {
                    if (Schema::hasColumn($table, $column)) {
                        Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropColumn($column));
                    }
                }
            }
        }

        if (Schema::hasColumn('product_stocks', 'purchase_detail_id')) {
            Schema::table('product_stocks', fn (Blueprint $table) => $table->dropColumn('purchase_detail_id'));
        }
    }
};
