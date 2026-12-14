<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B8: LC-তে কোন অর্ডার কত
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lc_orders', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('lc_id');
            $t->unsignedBigInteger('order_id')->nullable();
            $t->decimal('value', 20, 4)->default(0);
            $t->timestamps();
            $t->foreign('lc_id', 'lc_orders_lc_id_fk')->references('id')->on('lcs')->cascadeOnDelete();
            $t->foreign('order_id', 'lc_orders_order_id_fk')->references('id')->on('orders')->restrictOnDelete();
            $t->unique(['lc_id', 'order_id'], 'lc_orders_lc_id_order_id_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lc_orders');
    }
};
