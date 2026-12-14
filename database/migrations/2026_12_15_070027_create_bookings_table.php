<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B7: ফরওয়ার্ডারের কাছে বুকিং
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30); $t->unique('code', 'bookings_code_unique');
            $t->unsignedBigInteger('shipment_id')->nullable();
            $t->unsignedBigInteger('forwarder_id')->nullable();
            $t->string('booking_no', 191)->nullable();
            $t->date('booked_on')->nullable();
            $t->dateTime('cut_off')->nullable();
            $t->string('container_type', 30)->nullable();
            $t->integer('container_qty')->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('shipment_id', 'bookings_shipment_id_fk')->references('id')->on('shipments')->restrictOnDelete();
            $t->foreign('forwarder_id', 'bookings_forwarder_id_fk')->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
