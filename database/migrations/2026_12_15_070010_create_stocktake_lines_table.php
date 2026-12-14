<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B7: গণনার লাইন ও পার্থক্য
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stocktake_lines', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('stocktake_id');
            $t->unsignedBigInteger('product_id')->nullable();
            $t->decimal('system_qty', 18, 3)->default(0);
            $t->decimal('counted_qty', 18, 3)->default(0);
            $t->decimal('difference', 18, 3)->default(0);
            $t->timestamps();
            $t->foreign('stocktake_id', 'stocktake_lines_stocktake_id_fk')->references('id')->on('stocktakes')->cascadeOnDelete();
            $t->foreign('product_id', 'stocktake_lines_product_id_fk')->references('id')->on('products')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stocktake_lines');
    }
};
