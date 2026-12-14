<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B9: মাস বন্ধ
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('period_locks', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('financial_year_id')->nullable();
            $t->integer('month')->nullable();
            $t->dateTime('locked_at')->nullable();
            $t->unsignedBigInteger('locked_by')->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('financial_year_id', 'period_locks_financial_year_id_fk')->references('id')->on('financial_years')->restrictOnDelete();
            $t->foreign('locked_by', 'period_locks_locked_by_fk')->references('id')->on('admins')->restrictOnDelete();
            $t->unique(['financial_year_id', 'month'], 'period_locks_financial_year_id_month_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('period_locks');
    }
};
