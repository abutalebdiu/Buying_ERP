<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B4: প্রতি পিসে কাপড়/ট্রিমস
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bom_items', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('bom_id');
            $t->unsignedBigInteger('product_id')->nullable();
            $t->unsignedBigInteger('color_id')->nullable();
            $t->decimal('consumption', 18, 3)->default(0);
            $t->unsignedBigInteger('uom_id')->nullable();
            $t->decimal('wastage_pct', 7, 4)->default(0);
            $t->string('placement', 191)->nullable();
            $t->unsignedBigInteger('supplier_id')->nullable();
            $t->timestamps();
            $t->foreign('bom_id', 'bom_items_bom_id_fk')->references('id')->on('boms')->cascadeOnDelete();
            $t->foreign('product_id', 'bom_items_product_id_fk')->references('id')->on('products')->restrictOnDelete();
            $t->foreign('color_id', 'bom_items_color_id_fk')->references('id')->on('colors')->restrictOnDelete();
            $t->foreign('uom_id', 'bom_items_uom_id_fk')->references('id')->on('uoms')->restrictOnDelete();
            $t->foreign('supplier_id', 'bom_items_supplier_id_fk')->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bom_items');
    }
};
