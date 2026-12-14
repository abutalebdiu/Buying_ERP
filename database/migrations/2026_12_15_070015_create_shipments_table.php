<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B7: শিপমেন্ট (এক বা একাধিক অর্ডার)
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipments', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30); $t->unique('code', 'shipments_code_unique');
            $t->unsignedBigInteger('buyer_id')->nullable();
            $t->unsignedBigInteger('factory_id')->nullable();
            $t->string('business_model', 30)->nullable();
            $t->string('ship_mode', 30)->nullable();
            $t->unsignedBigInteger('incoterm_id')->nullable();
            $t->unsignedBigInteger('loading_port_id')->nullable();
            $t->unsignedBigInteger('discharge_port_id')->nullable();
            $t->string('destination', 191)->nullable();
            $t->unsignedBigInteger('forwarder_id')->nullable();
            $t->string('vessel', 191)->nullable();
            $t->string('voyage', 191)->nullable();
            $t->date('ex_factory_on')->nullable();
            $t->date('etd')->nullable();
            $t->date('eta')->nullable();
            $t->string('bl_no', 191)->nullable();
            $t->date('bl_date')->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('buyer_id', 'shipments_buyer_id_fk')->references('id')->on('users')->restrictOnDelete();
            $t->foreign('factory_id', 'shipments_factory_id_fk')->references('id')->on('users')->restrictOnDelete();
            $t->foreign('incoterm_id', 'shipments_incoterm_id_fk')->references('id')->on('incoterms')->restrictOnDelete();
            $t->foreign('loading_port_id', 'shipments_loading_port_id_fk')->references('id')->on('ports')->restrictOnDelete();
            $t->foreign('discharge_port_id', 'shipments_discharge_port_id_fk')->references('id')->on('ports')->restrictOnDelete();
            $t->foreign('forwarder_id', 'shipments_forwarder_id_fk')->references('id')->on('users')->restrictOnDelete();
            $t->index(['buyer_id', 'etd'], 'shipments_buyer_id_etd_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipments');
    }
};
