<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B6: কাপড়/ট্রিমস বুকিং (ডাইরেক্ট মডেলে)
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('material_bookings', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30); $t->unique('code', 'material_bookings_code_unique');
            $t->unsignedBigInteger('order_id')->nullable();
            $t->unsignedBigInteger('supplier_id')->nullable();
            $t->unsignedBigInteger('product_id')->nullable();
            $t->decimal('qty', 18, 3)->default(0);
            $t->unsignedBigInteger('uom_id')->nullable();
            $t->decimal('price', 20, 4)->default(0);
            $t->foreignId('currency_id')->nullable()->constrained('currencies')->restrictOnDelete();
            $t->decimal('exchange_rate', 18, 6)->default(1);
            $t->decimal('base_amount', 20, 2)->default(0);
            $t->date('eta')->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('order_id', 'material_bookings_order_id_fk')->references('id')->on('orders')->restrictOnDelete();
            $t->foreign('supplier_id', 'material_bookings_supplier_id_fk')->references('id')->on('users')->restrictOnDelete();
            $t->foreign('product_id', 'material_bookings_product_id_fk')->references('id')->on('products')->restrictOnDelete();
            $t->foreign('uom_id', 'material_bookings_uom_id_fk')->references('id')->on('uoms')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('material_bookings');
    }
};
