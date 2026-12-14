<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B4: ল্যাব ডিপ জমা ও অনুমোদন
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lab_dips', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('style_id')->nullable();
            $t->unsignedBigInteger('color_id')->nullable();
            $t->unsignedBigInteger('factory_id')->nullable();
            $t->integer('submit_no')->nullable();
            $t->date('submitted_on')->nullable();
            $t->string('result', 30)->nullable();
            $t->date('result_on')->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('style_id', 'lab_dips_style_id_fk')->references('id')->on('styles')->restrictOnDelete();
            $t->foreign('color_id', 'lab_dips_color_id_fk')->references('id')->on('colors')->restrictOnDelete();
            $t->foreign('factory_id', 'lab_dips_factory_id_fk')->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lab_dips');
    }
};
