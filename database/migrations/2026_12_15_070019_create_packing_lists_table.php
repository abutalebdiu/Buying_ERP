<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B7: প্যাকিং লিস্ট (warehouse_orders-এর বদলে)
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('packing_lists', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30); $t->unique('code', 'packing_lists_code_unique');
            $t->unsignedBigInteger('shipment_id')->nullable();
            $t->unsignedBigInteger('commercial_invoice_id')->nullable();
            $t->integer('total_cartons')->nullable();
            $t->decimal('net_kg', 18, 3)->default(0);
            $t->decimal('gross_kg', 18, 3)->default(0);
            $t->decimal('cbm', 18, 3)->default(0);
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('shipment_id', 'packing_lists_shipment_id_fk')->references('id')->on('shipments')->restrictOnDelete();
            $t->foreign('commercial_invoice_id', 'packing_lists_commercial_invoice_id_fk')->references('id')->on('commercial_invoices')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('packing_lists');
    }
};
