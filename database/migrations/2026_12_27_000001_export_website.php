<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The export-oriented public website (Dec 15).
 *
 * - website_leads gains what a buyer's inquiry form asks: country, product line, quantity,
 *   ship-by date and target price, and the ERP inquiry it was turned into.
 * - inquiries remember the website lead they came from and keep the buyer's note.
 * - Bangla is added as a site language (English stays the default).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('website_leads', function (Blueprint $t) {
            $t->string('country', 80)->nullable()->after('company');
            $t->unsignedInteger('quantity')->nullable()->after('product_name');
            $t->date('ship_by')->nullable()->after('quantity');
            $t->decimal('target_price', 12, 2)->nullable()->after('ship_by');
            $t->unsignedBigInteger('inquiry_id')->nullable()->after('handled_by')->index();
        });
        Schema::table('inquiries', function (Blueprint $t) {
            $t->unsignedBigInteger('website_lead_id')->nullable()->after('merchandiser_id')->index();
            $t->text('notes')->nullable()->after('website_lead_id');
        });
        if (Schema::hasTable('languages') && ! DB::table('languages')->where('code', 'bn')->exists()) {
            DB::table('languages')->insert(['name' => 'বাংলা', 'code' => 'bn', 'is_default' => 0, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::table('website_leads', fn (Blueprint $t) => $t->dropColumn(['country', 'quantity', 'ship_by', 'target_price', 'inquiry_id']));
        Schema::table('inquiries', fn (Blueprint $t) => $t->dropColumn(['website_lead_id', 'notes']));
        DB::table('languages')->where('code', 'bn')->where('is_default', 0)->delete();
    }
};
