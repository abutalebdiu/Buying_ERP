<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B3: accounts: bank account types, currency, SWIFT
// Only adds columns and foreign keys; no existing column is removed or renamed.
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('accounts', function (Blueprint $t) {
            $t->string('account_type', 30)->nullable()->default('current');
            $t->string('bank_name', 191)->nullable();
            $t->string('swift', 191)->nullable();
            $t->string('iban', 191)->nullable();
            $t->unsignedBigInteger('currency_id')->nullable();
            $t->unsignedBigInteger('branch_id')->nullable();
            $t->boolean('is_ad_bank')->default(false);
            $t->foreign('ledger_account_id', 'accounts_ledger_account_id_fk')->references('id')->on('ledger_accounts')->restrictOnDelete();
            $t->foreign('payment_method_id', 'accounts_payment_method_id_fk')->references('id')->on('payment_methods')->restrictOnDelete();
            $t->foreign('currency_id', 'accounts_currency_id_fk')->references('id')->on('currencies')->restrictOnDelete();
            $t->foreign('branch_id', 'accounts_branch_id_fk')->references('id')->on('branches')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('accounts', function (Blueprint $t) {
            $t->dropForeign('accounts_ledger_account_id_fk');
            $t->dropForeign('accounts_payment_method_id_fk');
            $t->dropForeign('accounts_currency_id_fk');
            $t->dropForeign('accounts_branch_id_fk');
        });
        if (Schema::hasIndex('accounts', 'accounts_ledger_account_id_fk')) {
            Schema::table('accounts', fn (Blueprint $t) => $t->dropIndex('accounts_ledger_account_id_fk'));
        }
        if (Schema::hasIndex('accounts', 'accounts_payment_method_id_fk')) {
            Schema::table('accounts', fn (Blueprint $t) => $t->dropIndex('accounts_payment_method_id_fk'));
        }
        Schema::table('accounts', function (Blueprint $t) {
            $t->dropColumn(['account_type', 'bank_name', 'swift', 'iban', 'currency_id', 'branch_id', 'is_ad_bank']);
        });
    }
};
