<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B5: quotation_details: style, unit, factory price, commission
// Only adds columns and foreign keys; no existing column is removed or renamed.
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quotation_details', function (Blueprint $t) {
            $t->unsignedBigInteger('style_id')->nullable();
            $t->unsignedBigInteger('uom_id')->nullable();
            $t->decimal('factory_price', 20, 4)->default(0);
            $t->string('commission_basis', 30)->nullable();
            $t->decimal('commission_rate', 18, 6)->default(0);
            $t->foreign('quotation_id', 'quotation_details_quotation_id_fk')->references('id')->on('quotations')->restrictOnDelete();
            $t->foreign('product_id', 'quotation_details_product_id_fk')->references('id')->on('products')->restrictOnDelete();
            $t->foreign('style_id', 'quotation_details_style_id_fk')->references('id')->on('styles')->restrictOnDelete();
            $t->foreign('uom_id', 'quotation_details_uom_id_fk')->references('id')->on('uoms')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('quotation_details', function (Blueprint $t) {
            $t->dropForeign('quotation_details_quotation_id_fk');
            $t->dropForeign('quotation_details_product_id_fk');
            $t->dropForeign('quotation_details_style_id_fk');
            $t->dropForeign('quotation_details_uom_id_fk');
        });
        if (Schema::hasIndex('quotation_details', 'quotation_details_quotation_id_fk')) {
            Schema::table('quotation_details', fn (Blueprint $t) => $t->dropIndex('quotation_details_quotation_id_fk'));
        }
        if (Schema::hasIndex('quotation_details', 'quotation_details_product_id_fk')) {
            Schema::table('quotation_details', fn (Blueprint $t) => $t->dropIndex('quotation_details_product_id_fk'));
        }
        Schema::table('quotation_details', function (Blueprint $t) {
            $t->dropColumn(['style_id', 'uom_id', 'factory_price', 'commission_basis', 'commission_rate']);
        });
    }
};
