<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B7: চুক্তির অর্ডার
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales_contract_orders', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('sales_contract_id');
            $t->unsignedBigInteger('order_id')->nullable();
            $t->decimal('value', 20, 4)->default(0);
            $t->timestamps();
            $t->foreign('sales_contract_id', 'sales_contract_orders_sales_contract_id_fk')->references('id')->on('sales_contracts')->cascadeOnDelete();
            $t->foreign('order_id', 'sales_contract_orders_order_id_fk')->references('id')->on('orders')->restrictOnDelete();
            $t->unique(['sales_contract_id', 'order_id'], 'sales_contract_orders_sales_contract_id_order_id_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_contract_orders');
    }
};
