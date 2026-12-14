<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B8: রপ্তানির টাকা আসা
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('realizations', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30); $t->unique('code', 'realizations_code_unique');
            $t->unsignedBigInteger('commercial_invoice_id')->nullable();
            $t->unsignedBigInteger('lc_document_submission_id')->nullable();
            $t->unsignedBigInteger('bill_submission_id')->nullable();
            $t->unsignedBigInteger('account_id')->nullable();
            $t->date('value_on')->nullable();
            $t->foreignId('currency_id')->nullable()->constrained('currencies')->restrictOnDelete();
            $t->decimal('exchange_rate', 18, 6)->default(1);
            $t->decimal('invoice_value', 20, 4)->default(0);
            $t->decimal('realized_amount', 20, 4)->default(0);
            $t->decimal('short_amount', 20, 4)->default(0);
            $t->decimal('bank_charges', 20, 4)->default(0);
            $t->decimal('base_amount', 20, 2)->default(0);
            $t->string('prc_no', 191)->nullable();
            $t->unsignedBigInteger('journal_entry_id')->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('commercial_invoice_id', 'realizations_commercial_invoice_id_fk')->references('id')->on('commercial_invoices')->restrictOnDelete();
            $t->foreign('lc_document_submission_id', 'realizations_lc_document_submission_id_fk')->references('id')->on('lc_document_submissions')->restrictOnDelete();
            $t->foreign('bill_submission_id', 'realizations_bill_submission_id_fk')->references('id')->on('bill_submissions')->restrictOnDelete();
            $t->foreign('account_id', 'realizations_account_id_fk')->references('id')->on('accounts')->restrictOnDelete();
            $t->foreign('journal_entry_id', 'realizations_journal_entry_id_fk')->references('id')->on('journal_entries')->restrictOnDelete();
            $t->index('value_on', 'realizations_value_on_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('realizations');
    }
};
