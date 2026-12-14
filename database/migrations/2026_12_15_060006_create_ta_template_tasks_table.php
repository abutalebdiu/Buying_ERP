<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B6: টেমপ্লেটের কাজ ও দিন
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ta_template_tasks', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('ta_template_id');
            $t->string('name', 191)->nullable();
            $t->string('base', 30)->nullable();
            $t->integer('offset_days')->nullable();
            $t->unsignedBigInteger('role_id')->nullable();
            $t->integer('sort')->nullable();
            $t->timestamps();
            $t->foreign('ta_template_id', 'ta_template_tasks_ta_template_id_fk')->references('id')->on('ta_templates')->cascadeOnDelete();
            $t->foreign('role_id', 'ta_template_tasks_role_id_fk')->references('id')->on('roles')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ta_template_tasks');
    }
};
