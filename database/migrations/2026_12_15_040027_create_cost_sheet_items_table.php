<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B4: খাতভিত্তিক খরচ
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cost_sheet_items', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('cost_sheet_id');
            $t->unsignedBigInteger('cost_head_id')->nullable();
            $t->unsignedBigInteger('product_id')->nullable();
            $t->decimal('consumption', 18, 3)->default(0);
            $t->decimal('unit_price', 20, 4)->default(0);
            $t->decimal('amount', 20, 4)->default(0);
            $t->timestamps();
            $t->foreign('cost_sheet_id', 'cost_sheet_items_cost_sheet_id_fk')->references('id')->on('cost_sheets')->cascadeOnDelete();
            $t->foreign('cost_head_id', 'cost_sheet_items_cost_head_id_fk')->references('id')->on('cost_heads')->restrictOnDelete();
            $t->foreign('product_id', 'cost_sheet_items_product_id_fk')->references('id')->on('products')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cost_sheet_items');
    }
};
