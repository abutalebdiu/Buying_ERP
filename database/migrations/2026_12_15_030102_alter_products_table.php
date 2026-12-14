<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B3: products: item type, unit, HS code
// Only adds columns and foreign keys; no existing column is removed or renamed.
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $t) {
            $t->string('item_type', 30)->nullable()->default('finished');
            $t->unsignedBigInteger('uom_id')->nullable();
            $t->unsignedBigInteger('hs_code_id')->nullable();
            $t->string('sku', 191)->nullable();
            $t->foreign('product_category_id', 'products_product_category_id_fk')->references('id')->on('product_categories')->restrictOnDelete();
            $t->foreign('product_brand_id', 'products_product_brand_id_fk')->references('id')->on('product_brands')->restrictOnDelete();
            $t->foreign('uom_id', 'products_uom_id_fk')->references('id')->on('uoms')->restrictOnDelete();
            $t->foreign('hs_code_id', 'products_hs_code_id_fk')->references('id')->on('hs_codes')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $t) {
            $t->dropForeign('products_product_category_id_fk');
            $t->dropForeign('products_product_brand_id_fk');
            $t->dropForeign('products_uom_id_fk');
            $t->dropForeign('products_hs_code_id_fk');
        });
        if (Schema::hasIndex('products', 'products_product_category_id_fk')) {
            Schema::table('products', fn (Blueprint $t) => $t->dropIndex('products_product_category_id_fk'));
        }
        if (Schema::hasIndex('products', 'products_product_brand_id_fk')) {
            Schema::table('products', fn (Blueprint $t) => $t->dropIndex('products_product_brand_id_fk'));
        }
        Schema::table('products', function (Blueprint $t) {
            $t->dropColumn(['item_type', 'uom_id', 'hs_code_id', 'sku']);
        });
    }
};
