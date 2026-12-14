<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B7: গ্রহণের লাইন
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grn_lines', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('grn_id');
            $t->unsignedBigInteger('product_id')->nullable();
            $t->unsignedBigInteger('purchase_detail_id')->nullable();
            $t->unsignedBigInteger('lot_id')->nullable();
            $t->unsignedBigInteger('bin_id')->nullable();
            $t->decimal('qty', 18, 3)->default(0);
            $t->unsignedBigInteger('uom_id')->nullable();
            $t->decimal('unit_cost', 20, 4)->default(0);
            $t->timestamps();
            $t->foreign('grn_id', 'grn_lines_grn_id_fk')->references('id')->on('grns')->cascadeOnDelete();
            $t->foreign('product_id', 'grn_lines_product_id_fk')->references('id')->on('products')->restrictOnDelete();
            $t->foreign('purchase_detail_id', 'grn_lines_purchase_detail_id_fk')->references('id')->on('purchase_details')->restrictOnDelete();
            $t->foreign('lot_id', 'grn_lines_lot_id_fk')->references('id')->on('lots')->restrictOnDelete();
            $t->foreign('bin_id', 'grn_lines_bin_id_fk')->references('id')->on('bins')->restrictOnDelete();
            $t->foreign('uom_id', 'grn_lines_uom_id_fk')->references('id')->on('uoms')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grn_lines');
    }
};
