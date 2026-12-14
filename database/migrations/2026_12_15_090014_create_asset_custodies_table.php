<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B9: সম্পদ কার কাছে
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_custodies', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('asset_id')->nullable();
            $t->unsignedBigInteger('employee_id')->nullable();
            $t->string('location', 191)->nullable();
            $t->date('given_on')->nullable();
            $t->date('returned_on')->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('asset_id', 'asset_custodies_asset_id_fk')->references('id')->on('assets')->restrictOnDelete();
            $t->foreign('employee_id', 'asset_custodies_employee_id_fk')->references('id')->on('employees')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_custodies');
    }
};
