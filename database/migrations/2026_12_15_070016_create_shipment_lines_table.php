<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B7: শিপমেন্টে কোন অর্ডার লাইন কত
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipment_lines', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('shipment_id');
            $t->unsignedBigInteger('order_detail_id')->nullable();
            $t->unsignedBigInteger('order_delivery_id')->nullable();
            $t->decimal('qty', 18, 3)->default(0);
            $t->integer('cartons')->nullable();
            $t->decimal('fob_value', 20, 4)->default(0);
            $t->timestamps();
            $t->foreign('shipment_id', 'shipment_lines_shipment_id_fk')->references('id')->on('shipments')->cascadeOnDelete();
            $t->foreign('order_detail_id', 'shipment_lines_order_detail_id_fk')->references('id')->on('order_details')->restrictOnDelete();
            $t->foreign('order_delivery_id', 'shipment_lines_order_delivery_id_fk')->references('id')->on('order_deliveries')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipment_lines');
    }
};
