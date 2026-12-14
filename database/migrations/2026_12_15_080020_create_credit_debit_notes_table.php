<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B8: ক্রেডিট/ডেবিট নোট
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('credit_debit_notes', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30); $t->unique('code', 'credit_debit_notes_code_unique');
            $t->string('note_type', 30)->nullable();
            $t->unsignedBigInteger('party_id')->nullable();
            $t->string('reference_type', 191)->nullable();
            $t->unsignedBigInteger('reference_id')->nullable();
            $t->foreignId('currency_id')->nullable()->constrained('currencies')->restrictOnDelete();
            $t->decimal('exchange_rate', 18, 6)->default(1);
            $t->decimal('amount', 20, 4)->default(0);
            $t->decimal('base_amount', 20, 2)->default(0);
            $t->text('reason')->nullable();
            $t->unsignedBigInteger('journal_entry_id')->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('party_id', 'credit_debit_notes_party_id_fk')->references('id')->on('users')->restrictOnDelete();
            $t->foreign('journal_entry_id', 'credit_debit_notes_journal_entry_id_fk')->references('id')->on('journal_entries')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('credit_debit_notes');
    }
};
