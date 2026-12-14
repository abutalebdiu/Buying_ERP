<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B7: বিল অফ এক্সপোর্ট (কাস্টমস)
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('export_declarations', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('shipment_id')->nullable();
            $t->string('number', 191)->nullable();
            $t->date('declared_on')->nullable();
            $t->string('customs_station', 191)->nullable();
            $t->unsignedBigInteger('cnf_agent_id')->nullable();
            $t->decimal('assessed_value', 20, 4)->default(0);
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('shipment_id', 'export_declarations_shipment_id_fk')->references('id')->on('shipments')->restrictOnDelete();
            $t->foreign('cnf_agent_id', 'export_declarations_cnf_agent_id_fk')->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('export_declarations');
    }
};
