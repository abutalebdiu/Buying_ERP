<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B7: কনটেইনার ও সিল
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('containers', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('shipment_id')->nullable();
            $t->string('container_no', 191)->nullable();
            $t->string('seal_no', 191)->nullable();
            $t->string('size', 30)->nullable();
            $t->decimal('cbm', 18, 3)->default(0);
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('shipment_id', 'containers_shipment_id_fk')->references('id')->on('shipments')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('containers');
    }
};
