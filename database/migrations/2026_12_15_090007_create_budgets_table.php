<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B9: বাজেট (বছর, ব্রাঞ্চ, কস্ট সেন্টার)
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('budgets', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('financial_year_id')->nullable();
            $t->unsignedBigInteger('branch_id')->nullable();
            $t->unsignedBigInteger('cost_center_id')->nullable();
            $t->string('name', 191)->nullable();
            $t->integer('version')->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('financial_year_id', 'budgets_financial_year_id_fk')->references('id')->on('financial_years')->restrictOnDelete();
            $t->foreign('branch_id', 'budgets_branch_id_fk')->references('id')->on('branches')->restrictOnDelete();
            $t->foreign('cost_center_id', 'budgets_cost_center_id_fk')->references('id')->on('cost_centers')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('budgets');
    }
};
