<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B6: ইন্সপেকশনে পাওয়া ডিফেক্ট
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inspection_defects', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('inspection_id');
            $t->unsignedBigInteger('defect_code_id')->nullable();
            $t->string('severity', 30)->nullable();
            $t->integer('qty')->nullable();
            $t->string('remark', 191)->nullable();
            $t->timestamps();
            $t->foreign('inspection_id', 'inspection_defects_inspection_id_fk')->references('id')->on('inspections')->cascadeOnDelete();
            $t->foreign('defect_code_id', 'inspection_defects_defect_code_id_fk')->references('id')->on('defect_codes')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inspection_defects');
    }
};
