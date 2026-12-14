<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B7: ট্রান্সফারের লাইন
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_transfer_lines', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('stock_transfer_id');
            $t->unsignedBigInteger('product_id')->nullable();
            $t->unsignedBigInteger('lot_id')->nullable();
            $t->decimal('qty', 18, 3)->default(0);
            $t->timestamps();
            $t->foreign('stock_transfer_id', 'stock_transfer_lines_stock_transfer_id_fk')->references('id')->on('stock_transfers')->cascadeOnDelete();
            $t->foreign('product_id', 'stock_transfer_lines_product_id_fk')->references('id')->on('products')->restrictOnDelete();
            $t->foreign('lot_id', 'stock_transfer_lines_lot_id_fk')->references('id')->on('lots')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_transfer_lines');
    }
};
