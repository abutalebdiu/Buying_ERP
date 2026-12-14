<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B4: টেক প্যাক ভার্সন
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tech_packs', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('style_id')->nullable();
            $t->integer('version')->nullable();
            $t->date('received_on')->nullable();
            $t->text('note')->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('style_id', 'tech_packs_style_id_fk')->references('id')->on('styles')->restrictOnDelete();
            $t->unique(['style_id', 'version'], 'tech_packs_style_id_version_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tech_packs');
    }
};
