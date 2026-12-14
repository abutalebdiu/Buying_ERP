<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B3: users: party types and trade terms
// Only adds columns and foreign keys; no existing column is removed or renamed.
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('code', 30)->nullable();
            $t->unsignedBigInteger('country_id')->nullable();
            $t->unsignedBigInteger('currency_id')->nullable();
            $t->unsignedBigInteger('payment_term_id')->nullable();
            $t->decimal('credit_limit', 20, 2)->default(0);
            $t->boolean('is_bonded')->default(false);
            $t->string('bond_licence_no', 191)->nullable();
            $t->date('bond_expires_on')->nullable();
            $t->unsignedBigInteger('branch_id')->nullable();
            $t->unique('code', 'users_code_unique');
            $t->foreign('country_id', 'users_country_id_fk')->references('id')->on('countries')->restrictOnDelete();
            $t->foreign('currency_id', 'users_currency_id_fk')->references('id')->on('currencies')->restrictOnDelete();
            $t->foreign('payment_term_id', 'users_payment_term_id_fk')->references('id')->on('payment_terms')->restrictOnDelete();
            $t->foreign('branch_id', 'users_branch_id_fk')->references('id')->on('branches')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->dropForeign('users_country_id_fk');
            $t->dropForeign('users_currency_id_fk');
            $t->dropForeign('users_payment_term_id_fk');
            $t->dropForeign('users_branch_id_fk');
            $t->dropUnique('users_code_unique');
        });
        Schema::table('users', function (Blueprint $t) {
            $t->dropColumn(['code', 'country_id', 'currency_id', 'payment_term_id', 'credit_limit', 'is_bonded', 'bond_licence_no', 'bond_expires_on', 'branch_id']);
        });
    }
};
