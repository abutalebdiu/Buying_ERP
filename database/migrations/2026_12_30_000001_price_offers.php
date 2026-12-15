<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The old quotation becomes the buyer price offer (App\Http\Controllers\Admin\Costing\PriceOfferController):
 * export prices carry four decimals like order lines, an offer remembers the revision it came from, and
 * whether the buyer took it (Open / Won / Lost, with the reason for a loss). Nothing is removed.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE quotation_details MODIFY price DECIMAL(20,4) NULL');
        Schema::table('quotations', function (Blueprint $t) {
            if (! Schema::hasColumn('quotations', 'revised_from_id')) {
                $t->unsignedBigInteger('revised_from_id')->nullable()->after('revision')->index();
            }
            if (! Schema::hasColumn('quotations', 'outcome')) {
                $t->string('outcome', 20)->nullable()->after('revised_from_id');
                $t->string('outcome_note', 191)->nullable()->after('outcome');
            }
        });
    }

    public function down(): void
    {
        Schema::table('quotations', function (Blueprint $t) {
            foreach (['revised_from_id', 'outcome', 'outcome_note'] as $c) {
                if (Schema::hasColumn('quotations', $c)) {
                    $t->dropColumn($c);
                }
            }
        });
        DB::statement('ALTER TABLE quotation_details MODIFY price DECIMAL(20,2) NULL');
    }
};
