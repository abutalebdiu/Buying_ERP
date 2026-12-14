<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B6: সংশোধনী ব্যবস্থা
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('capas', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('inspection_id')->nullable();
            $t->text('action')->nullable();
            $t->unsignedBigInteger('owner_id')->nullable();
            $t->date('due_on')->nullable();
            $t->date('closed_on')->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('inspection_id', 'capas_inspection_id_fk')->references('id')->on('inspections')->restrictOnDelete();
            $t->foreign('owner_id', 'capas_owner_id_fk')->references('id')->on('employees')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('capas');
    }
};
