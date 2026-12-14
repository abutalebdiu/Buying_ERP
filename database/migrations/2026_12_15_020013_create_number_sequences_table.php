<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B2: ডকুমেন্ট নম্বর: প্রিফিক্স, ব্রাঞ্চ ও বছরভিত্তিক
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('number_sequences', function (Blueprint $t) {
            $t->id();
            $t->string('doc_type', 30)->nullable();
            $t->unsignedBigInteger('branch_id')->nullable();
            $t->unsignedBigInteger('financial_year_id')->nullable();
            $t->string('prefix', 191)->nullable();
            $t->integer('next_no')->nullable();
            $t->integer('padding')->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('branch_id', 'number_sequences_branch_id_fk')->references('id')->on('branches')->restrictOnDelete();
            $t->foreign('financial_year_id', 'number_sequences_financial_year_id_fk')->references('id')->on('financial_years')->restrictOnDelete();
            $t->unique(['doc_type', 'branch_id', 'financial_year_id'], 'number_sequences_doc_type_branch_id_financial_year_id_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('number_sequences');
    }
};
