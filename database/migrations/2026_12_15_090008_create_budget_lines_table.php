<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B9: মাসভিত্তিক লেজার বাজেট
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('budget_lines', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('budget_id');
            $t->unsignedBigInteger('ledger_account_id')->nullable();
            $t->integer('month')->nullable();
            $t->decimal('amount', 20, 2)->default(0);
            $t->timestamps();
            $t->foreign('budget_id', 'budget_lines_budget_id_fk')->references('id')->on('budgets')->cascadeOnDelete();
            $t->foreign('ledger_account_id', 'budget_lines_ledger_account_id_fk')->references('id')->on('ledger_accounts')->restrictOnDelete();
            $t->unique(['budget_id', 'ledger_account_id', 'month'], 'budget_lines_budget_id_ledger_account_id_month_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('budget_lines');
    }
};
