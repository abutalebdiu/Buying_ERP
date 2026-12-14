<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B7: সার্টিফিকেট অফ অরিজিন/GSP/REX
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coo_records', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('shipment_id')->nullable();
            $t->string('type', 30)->nullable();
            $t->string('number', 191)->nullable();
            $t->date('issued_on')->nullable();
            $t->string('issued_by', 191)->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('shipment_id', 'coo_records_shipment_id_fk')->references('id')->on('shipments')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coo_records');
    }
};
