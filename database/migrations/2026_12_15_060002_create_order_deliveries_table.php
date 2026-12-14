<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B6: ভাগে ভাগে শিপমেন্টের সূচি
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_deliveries', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('order_id')->nullable();
            $t->unsignedBigInteger('order_detail_id')->nullable();
            $t->integer('delivery_no')->nullable();
            $t->date('ex_factory_on')->nullable();
            $t->date('etd')->nullable();
            $t->decimal('qty', 18, 3)->default(0);
            $t->string('ship_mode', 30)->nullable();
            $t->unsignedBigInteger('destination_port_id')->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('order_id', 'order_deliveries_order_id_fk')->references('id')->on('orders')->restrictOnDelete();
            $t->foreign('order_detail_id', 'order_deliveries_order_detail_id_fk')->references('id')->on('order_details')->restrictOnDelete();
            $t->foreign('destination_port_id', 'order_deliveries_destination_port_id_fk')->references('id')->on('ports')->restrictOnDelete();
            $t->index('ex_factory_on', 'order_deliveries_ex_factory_on_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_deliveries');
    }
};
