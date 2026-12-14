<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Budget and treasury (design 7.14, plan step S50).
 *
 * The tables come from batch B9 (budgets, budget_lines, cash_forecasts). This adds a budget's stage
 * (Draft, Approved, Superseded), who approved it and when, remarks, a short description and a settled date for a
 * cash forecast line, and the settings: what happens when spending goes over budget, how many weeks the cash
 * forecast covers, the lowest cash balance to keep and how many days after shipment export money is expected.
 */
return new class extends Migration
{
    private array $settings = [
        // Spending over an approved budget: off (say nothing), warn (save and warn) or block (refuse).
        ['budget.control', 'warn', 'string'],
        // Weeks the cash forecast covers on the Treasury Desk.
        ['treasury.weeks', '13', 'number'],
        // The lowest cash and bank balance (BDT) to keep; weeks under it are marked.
        ['treasury.min_cash', '0', 'number'],
        // Days after the B/L date that export money is expected when nothing else says.
        ['treasury.export_days', '60', 'number'],
    ];

    public function up(): void
    {
        Schema::table('budgets', function (Blueprint $t) {
            $t->string('stage', 20)->default('Draft')->after('version');
            $t->foreignId('approved_by')->nullable()->after('stage')->constrained('admins')->nullOnDelete();
            $t->timestamp('approved_at')->nullable()->after('approved_by');
            $t->text('remarks')->nullable()->after('approved_at');
            $t->index(['financial_year_id', 'stage']);
        });
        Schema::table('cash_forecasts', function (Blueprint $t) {
            $t->string('description', 191)->nullable()->after('direction');
            $t->date('settled_on')->nullable()->after('probability');
            $t->text('remarks')->nullable()->after('settled_on');
        });

        foreach ($this->settings as [$key, $value, $type]) {
            if (! DB::table('settings')->where('key', $key)->exists()) {
                DB::table('settings')->insert(['key' => $key, 'group' => explode('.', $key)[0], 'value' => $value, 'type' => $type, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        DB::table('settings')->whereIn('key', array_column($this->settings, 0))->delete();
        $drop = fn (string $table, array $cols) => array_values(array_filter($cols, fn ($c) => Schema::hasColumn($table, $c)));
        if ($cols = $drop('cash_forecasts', ['description', 'settled_on', 'remarks'])) {
            Schema::table('cash_forecasts', fn (Blueprint $t) => $t->dropColumn($cols));
        }
        $indexes = collect(Schema::getIndexes('budgets'))->pluck('name')->all();
        Schema::table('budgets', function (Blueprint $t) use ($indexes) {
            // The financial year's foreign key leans on the new index, so it gets its own index back first.
            if (in_array('budgets_financial_year_id_stage_index', $indexes, true)) {
                if (! in_array('budgets_financial_year_id_fk', $indexes, true)) {
                    $t->index('financial_year_id', 'budgets_financial_year_id_fk');
                }
                $t->dropIndex(['financial_year_id', 'stage']);
            }
        });
        if (Schema::hasColumn('budgets', 'approved_by')) {
            Schema::table('budgets', fn (Blueprint $t) => $t->dropConstrainedForeignId('approved_by'));
        }
        if ($cols = $drop('budgets', ['stage', 'approved_at', 'remarks'])) {
            Schema::table('budgets', fn (Blueprint $t) => $t->dropColumn($cols));
        }
    }
};
