<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B7: গুদামের ভেতরের জায়গা
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bins', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('warehouse_id')->nullable();
            $t->string('code', 30)->nullable();
            $t->string('name', 191)->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('warehouse_id', 'bins_warehouse_id_fk')->references('id')->on('warehouses')->restrictOnDelete();
            $t->unique(['warehouse_id', 'code'], 'bins_warehouse_id_code_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bins');
    }
};
