<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B7: গুদাম থেকে গুদামে
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_transfers', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30); $t->unique('code', 'stock_transfers_code_unique');
            $t->unsignedBigInteger('from_warehouse_id')->nullable();
            $t->unsignedBigInteger('to_warehouse_id')->nullable();
            $t->date('transfer_on')->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('from_warehouse_id', 'stock_transfers_from_warehouse_id_fk')->references('id')->on('warehouses')->restrictOnDelete();
            $t->foreign('to_warehouse_id', 'stock_transfers_to_warehouse_id_fk')->references('id')->on('warehouses')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_transfers');
    }
};
