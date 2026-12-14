<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B8: LC ছাড়া (TT/DP/DA) বিল জমা
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bill_submissions', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30); $t->unique('code', 'bill_submissions_code_unique');
            $t->unsignedBigInteger('commercial_invoice_id')->nullable();
            $t->unsignedBigInteger('account_id')->nullable();
            $t->date('submitted_on')->nullable();
            $t->decimal('amount', 20, 4)->default(0);
            $t->foreignId('currency_id')->nullable()->constrained('currencies')->restrictOnDelete();
            $t->decimal('exchange_rate', 18, 6)->default(1);
            $t->decimal('base_amount', 20, 2)->default(0);
            $t->date('due_on')->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('commercial_invoice_id', 'bill_submissions_commercial_invoice_id_fk')->references('id')->on('commercial_invoices')->restrictOnDelete();
            $t->foreign('account_id', 'bill_submissions_account_id_fk')->references('id')->on('accounts')->restrictOnDelete();
            $t->index('due_on', 'bill_submissions_due_on_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bill_submissions');
    }
};
