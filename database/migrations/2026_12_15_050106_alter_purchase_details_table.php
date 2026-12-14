<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B5: purchase_details: unit, order line, colour
// Only adds columns and foreign keys; no existing column is removed or renamed.
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_details', function (Blueprint $t) {
            $t->unsignedBigInteger('uom_id')->nullable();
            $t->unsignedBigInteger('order_detail_id')->nullable();
            $t->unsignedBigInteger('color_id')->nullable();
            $t->foreign('purchase_id', 'purchase_details_purchase_id_fk')->references('id')->on('purchses')->restrictOnDelete();
            $t->foreign('product_id', 'purchase_details_product_id_fk')->references('id')->on('products')->restrictOnDelete();
            $t->foreign('uom_id', 'purchase_details_uom_id_fk')->references('id')->on('uoms')->restrictOnDelete();
            $t->foreign('order_detail_id', 'purchase_details_order_detail_id_fk')->references('id')->on('order_details')->restrictOnDelete();
            $t->foreign('color_id', 'purchase_details_color_id_fk')->references('id')->on('colors')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('purchase_details', function (Blueprint $t) {
            $t->dropForeign('purchase_details_purchase_id_fk');
            $t->dropForeign('purchase_details_product_id_fk');
            $t->dropForeign('purchase_details_uom_id_fk');
            $t->dropForeign('purchase_details_order_detail_id_fk');
            $t->dropForeign('purchase_details_color_id_fk');
        });
        if (Schema::hasIndex('purchase_details', 'purchase_details_purchase_id_fk')) {
            Schema::table('purchase_details', fn (Blueprint $t) => $t->dropIndex('purchase_details_purchase_id_fk'));
        }
        if (Schema::hasIndex('purchase_details', 'purchase_details_product_id_fk')) {
            Schema::table('purchase_details', fn (Blueprint $t) => $t->dropIndex('purchase_details_product_id_fk'));
        }
        Schema::table('purchase_details', function (Blueprint $t) {
            $t->dropColumn(['uom_id', 'order_detail_id', 'color_id']);
        });
    }
};
