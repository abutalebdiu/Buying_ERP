<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B7: অর্ডারের জন্য স্টক আটকে রাখা
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('product_id')->nullable();
            $t->unsignedBigInteger('warehouse_id')->nullable();
            $t->unsignedBigInteger('order_id')->nullable();
            $t->decimal('qty', 18, 3)->default(0);
            $t->dateTime('released_at')->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('product_id', 'reservations_product_id_fk')->references('id')->on('products')->restrictOnDelete();
            $t->foreign('warehouse_id', 'reservations_warehouse_id_fk')->references('id')->on('warehouses')->restrictOnDelete();
            $t->foreign('order_id', 'reservations_order_id_fk')->references('id')->on('orders')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
