<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B8: ব্যাক-টু-ব্যাক LC (বন্ড সেটিং চালু থাকলে), নিট FOB সীমা
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('btb_lcs', function (Blueprint $t) {
            $t->id();
            $t->string('btb_no', 191); $t->unique('btb_no', 'btb_lcs_btb_no_unique');
            $t->unsignedBigInteger('master_lc_id')->nullable();
            $t->unsignedBigInteger('sales_contract_id')->nullable();
            $t->unsignedBigInteger('supplier_id')->nullable();
            $t->unsignedBigInteger('account_id')->nullable();
            $t->foreignId('currency_id')->nullable()->constrained('currencies')->restrictOnDelete();
            $t->decimal('exchange_rate', 18, 6)->default(1);
            $t->decimal('base_amount', 20, 2)->default(0);
            $t->decimal('amount', 20, 4)->default(0);
            $t->decimal('margin_pct', 7, 4)->default(0);
            $t->decimal('margin_amount', 20, 4)->default(0);
            $t->date('issued_on')->nullable();
            $t->date('expires_on')->nullable();
            $t->integer('usance_days')->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('master_lc_id', 'btb_lcs_master_lc_id_fk')->references('id')->on('lcs')->restrictOnDelete();
            $t->foreign('sales_contract_id', 'btb_lcs_sales_contract_id_fk')->references('id')->on('sales_contracts')->restrictOnDelete();
            $t->foreign('supplier_id', 'btb_lcs_supplier_id_fk')->references('id')->on('users')->restrictOnDelete();
            $t->foreign('account_id', 'btb_lcs_account_id_fk')->references('id')->on('accounts')->restrictOnDelete();
            $t->index('expires_on', 'btb_lcs_expires_on_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('btb_lcs');
    }
};
