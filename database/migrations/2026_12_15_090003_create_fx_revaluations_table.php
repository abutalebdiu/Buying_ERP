<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B9: মাস শেষে বৈদেশিক পাওনার পুনর্মূল্যায়ন
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fx_revaluations', function (Blueprint $t) {
            $t->id();
            $t->date('revalued_on')->nullable();
            $t->unsignedBigInteger('currency_id')->nullable();
            $t->decimal('rate', 18, 6)->default(0);
            $t->unsignedBigInteger('ledger_account_id')->nullable();
            $t->decimal('gain_loss', 20, 2)->default(0);
            $t->unsignedBigInteger('journal_entry_id')->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('currency_id', 'fx_revaluations_currency_id_fk')->references('id')->on('currencies')->restrictOnDelete();
            $t->foreign('ledger_account_id', 'fx_revaluations_ledger_account_id_fk')->references('id')->on('ledger_accounts')->restrictOnDelete();
            $t->foreign('journal_entry_id', 'fx_revaluations_journal_entry_id_fk')->references('id')->on('journal_entries')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fx_revaluations');
    }
};
