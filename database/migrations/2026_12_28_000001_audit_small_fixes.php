<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Audit phase 1, small fixes (docs: Buying_ERP_Full_Audit, section 7).
 *
 *  - UD (Utilisation Declaration, BGMEA e-UD) number, date and amendment on export LCs and sales
 *    contracts. A buying house records the factory's UD here; a bonded exporter its own.
 *  - The company's REX number (EU GSP registered exporter, EPB), and per commercial invoice whether the
 *    REX "statement on origin" is printed on it.
 *  - Setting commission.max_from_proceeds_pct: the most commission taken out of export money, in percent
 *    of the invoice value (Bangladesh Bank FEPD circular 26, 30 Jul 2026: 5%). 0 turns the check off.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['lcs', 'sales_contracts'] as $table) {
            Schema::table($table, function (Blueprint $t) use ($table) {
                if (! Schema::hasColumn($table, 'ud_no')) {
                    $t->string('ud_no', 60)->nullable()->after('remarks');
                    $t->date('ud_date')->nullable()->after('ud_no');
                    $t->string('ud_amendment', 60)->nullable()->after('ud_date');
                }
            });
        }

        Schema::table('commercial_invoices', function (Blueprint $t) {
            if (! Schema::hasColumn('commercial_invoices', 'origin_statement')) {
                $t->boolean('origin_statement')->default(false)->after('remarks');
            }
        });

        Schema::table('general_settings', function (Blueprint $t) {
            if (! Schema::hasColumn('general_settings', 'rex_no')) {
                $t->string('rex_no', 40)->nullable();
            }
        });

        if (! DB::table('settings')->where('key', 'commission.max_from_proceeds_pct')->exists()) {
            DB::table('settings')->insert([
                'key' => 'commission.max_from_proceeds_pct', 'group' => 'commission', 'value' => '5', 'type' => 'number',
                'status' => 'Active', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        // Most one file on a record may weigh, in MB (the server's PHP upload limit still applies).
        if (! DB::table('settings')->where('key', 'attachments.max_mb')->exists()) {
            DB::table('settings')->insert([
                'key' => 'attachments.max_mb', 'group' => 'attachments', 'value' => '10', 'type' => 'number',
                'status' => 'Active', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('settings')->whereIn('key', ['commission.max_from_proceeds_pct', 'attachments.max_mb'])->delete();

        Schema::table('general_settings', fn (Blueprint $t) => $t->dropColumn('rex_no'));
        Schema::table('commercial_invoices', fn (Blueprint $t) => $t->dropColumn('origin_statement'));
        foreach (['lcs', 'sales_contracts'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn(['ud_no', 'ud_date', 'ud_amendment']));
        }
    }
};
