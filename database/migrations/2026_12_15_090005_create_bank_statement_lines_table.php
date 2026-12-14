<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B9: ব্যাংক স্টেটমেন্টের লাইন (মিলানোর জন্য)
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bank_statement_lines', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('bank_reconciliation_id');
            $t->date('line_on')->nullable();
            $t->string('description', 191)->nullable();
            $t->decimal('debit', 20, 2)->default(0);
            $t->decimal('credit', 20, 2)->default(0);
            $t->unsignedBigInteger('journal_line_id')->nullable();
            $t->timestamps();
            $t->foreign('bank_reconciliation_id', 'bank_statement_lines_bank_reconciliation_id_fk')->references('id')->on('bank_reconciliations')->cascadeOnDelete();
            $t->foreign('journal_line_id', 'bank_statement_lines_journal_line_id_fk')->references('id')->on('journal_lines')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_statement_lines');
    }
};
