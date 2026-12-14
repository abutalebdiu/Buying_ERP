<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B4: বায়ারের ইনকোয়ারি
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inquiries', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30); $t->unique('code', 'inquiries_code_unique');
            $t->unsignedBigInteger('buyer_id')->nullable();
            $t->date('received_on')->nullable();
            $t->date('due_on')->nullable();
            $t->unsignedBigInteger('season_id')->nullable();
            $t->unsignedBigInteger('merchandiser_id')->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('buyer_id', 'inquiries_buyer_id_fk')->references('id')->on('users')->restrictOnDelete();
            $t->foreign('season_id', 'inquiries_season_id_fk')->references('id')->on('seasons')->restrictOnDelete();
            $t->foreign('merchandiser_id', 'inquiries_merchandiser_id_fk')->references('id')->on('employees')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inquiries');
    }
};
