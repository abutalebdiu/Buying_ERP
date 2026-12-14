<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B3: product_categories: category tree and item type
// Only adds columns and foreign keys; no existing column is removed or renamed.
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_categories', function (Blueprint $t) {
            $t->unsignedBigInteger('parent_id')->nullable();
            $t->string('item_type', 30)->nullable()->default('finished');
            $t->string('code', 30)->nullable();
            $t->foreign('parent_id', 'product_categories_parent_id_fk')->references('id')->on('product_categories')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('product_categories', function (Blueprint $t) {
            $t->dropForeign('product_categories_parent_id_fk');
        });
        Schema::table('product_categories', function (Blueprint $t) {
            $t->dropColumn(['parent_id', 'item_type', 'code']);
        });
    }
};
