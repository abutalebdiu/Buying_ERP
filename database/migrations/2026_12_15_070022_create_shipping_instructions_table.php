<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B7: ফরওয়ার্ডারকে নির্দেশনা
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipping_instructions', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('shipment_id')->nullable();
            $t->date('sent_on')->nullable();
            $t->text('notify_party')->nullable();
            $t->text('consignee')->nullable();
            $t->text('marks')->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('shipment_id', 'shipping_instructions_shipment_id_fk')->references('id')->on('shipments')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipping_instructions');
    }
};
