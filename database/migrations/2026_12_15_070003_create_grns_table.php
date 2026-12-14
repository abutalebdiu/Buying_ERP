<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B7: মাল গ্রহণ
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grns', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30); $t->unique('code', 'grns_code_unique');
            $t->unsignedBigInteger('warehouse_id')->nullable();
            $t->unsignedBigInteger('supplier_id')->nullable();
            $t->unsignedBigInteger('purchase_id')->nullable();
            $t->unsignedBigInteger('material_booking_id')->nullable();
            $t->date('received_on')->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('warehouse_id', 'grns_warehouse_id_fk')->references('id')->on('warehouses')->restrictOnDelete();
            $t->foreign('supplier_id', 'grns_supplier_id_fk')->references('id')->on('users')->restrictOnDelete();
            $t->foreign('purchase_id', 'grns_purchase_id_fk')->references('id')->on('purchses')->restrictOnDelete();
            $t->foreign('material_booking_id', 'grns_material_booking_id_fk')->references('id')->on('material_bookings')->restrictOnDelete();
            $t->index(['warehouse_id', 'received_on'], 'grns_warehouse_id_received_on_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grns');
    }
};
