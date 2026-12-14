<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B8: প্যাকিং ক্রেডিট/রপ্তানি ঋণ
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('export_loans', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30); $t->unique('code', 'export_loans_code_unique');
            $t->unsignedBigInteger('bank_facility_id')->nullable();
            $t->unsignedBigInteger('lc_id')->nullable();
            $t->unsignedBigInteger('sales_contract_id')->nullable();
            $t->date('disbursed_on')->nullable();
            $t->decimal('amount', 20, 4)->default(0);
            $t->foreignId('currency_id')->nullable()->constrained('currencies')->restrictOnDelete();
            $t->decimal('exchange_rate', 18, 6)->default(1);
            $t->decimal('base_amount', 20, 2)->default(0);
            $t->decimal('interest_rate', 7, 4)->default(0);
            $t->date('due_on')->nullable();
            $t->decimal('adjusted_amount', 20, 4)->default(0);
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('bank_facility_id', 'export_loans_bank_facility_id_fk')->references('id')->on('bank_facilities')->restrictOnDelete();
            $t->foreign('lc_id', 'export_loans_lc_id_fk')->references('id')->on('lcs')->restrictOnDelete();
            $t->foreign('sales_contract_id', 'export_loans_sales_contract_id_fk')->references('id')->on('sales_contracts')->restrictOnDelete();
            $t->index('due_on', 'export_loans_due_on_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('export_loans');
    }
};
