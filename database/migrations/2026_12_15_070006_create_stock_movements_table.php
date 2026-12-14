<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B7: প্রতিটা স্টক নড়াচড়া (product_stocks-এর পরের ধাপ)
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('product_id')->nullable();
            $t->unsignedBigInteger('warehouse_id')->nullable();
            $t->unsignedBigInteger('bin_id')->nullable();
            $t->unsignedBigInteger('lot_id')->nullable();
            $t->unsignedBigInteger('color_id')->nullable();
            $t->unsignedBigInteger('size_id')->nullable();
            $t->string('direction', 30)->nullable();
            $t->decimal('qty', 18, 3)->default(0);
            $t->decimal('unit_cost', 20, 4)->default(0);
            $t->string('source_type', 191)->nullable();
            $t->unsignedBigInteger('source_id')->nullable();
            $t->date('moved_on')->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('product_id', 'stock_movements_product_id_fk')->references('id')->on('products')->restrictOnDelete();
            $t->foreign('warehouse_id', 'stock_movements_warehouse_id_fk')->references('id')->on('warehouses')->restrictOnDelete();
            $t->foreign('bin_id', 'stock_movements_bin_id_fk')->references('id')->on('bins')->restrictOnDelete();
            $t->foreign('lot_id', 'stock_movements_lot_id_fk')->references('id')->on('lots')->restrictOnDelete();
            $t->foreign('color_id', 'stock_movements_color_id_fk')->references('id')->on('colors')->restrictOnDelete();
            $t->foreign('size_id', 'stock_movements_size_id_fk')->references('id')->on('sizes')->restrictOnDelete();
            $t->index(['product_id', 'warehouse_id'], 'stock_movements_product_id_warehouse_id_idx');
            $t->index(['source_type', 'source_id'], 'stock_movements_source_type_source_id_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
