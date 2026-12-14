<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B5: quotations: business model, currency, terms, revision
// Only adds columns and foreign keys; no existing column is removed or renamed.
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quotations', function (Blueprint $t) {
            $t->string('business_model', 30)->nullable()->default('agency');
            $t->unsignedBigInteger('inquiry_id')->nullable();
            $t->unsignedBigInteger('cost_sheet_id')->nullable();
            $t->unsignedBigInteger('currency_id')->nullable();
            $t->decimal('exchange_rate', 18, 6)->default(1);
            $t->decimal('base_total', 20, 2)->default(0);
            $t->unsignedBigInteger('incoterm_id')->nullable();
            $t->unsignedBigInteger('payment_term_id')->nullable();
            $t->date('valid_until')->nullable();
            $t->integer('revision')->nullable();
            $t->unsignedBigInteger('branch_id')->nullable();
            $t->foreign('customer_id', 'quotations_customer_id_fk')->references('id')->on('users')->restrictOnDelete();
            $t->foreign('inquiry_id', 'quotations_inquiry_id_fk')->references('id')->on('inquiries')->restrictOnDelete();
            $t->foreign('cost_sheet_id', 'quotations_cost_sheet_id_fk')->references('id')->on('cost_sheets')->restrictOnDelete();
            $t->foreign('currency_id', 'quotations_currency_id_fk')->references('id')->on('currencies')->restrictOnDelete();
            $t->foreign('incoterm_id', 'quotations_incoterm_id_fk')->references('id')->on('incoterms')->restrictOnDelete();
            $t->foreign('payment_term_id', 'quotations_payment_term_id_fk')->references('id')->on('payment_terms')->restrictOnDelete();
            $t->foreign('branch_id', 'quotations_branch_id_fk')->references('id')->on('branches')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('quotations', function (Blueprint $t) {
            $t->dropForeign('quotations_customer_id_fk');
            $t->dropForeign('quotations_inquiry_id_fk');
            $t->dropForeign('quotations_cost_sheet_id_fk');
            $t->dropForeign('quotations_currency_id_fk');
            $t->dropForeign('quotations_incoterm_id_fk');
            $t->dropForeign('quotations_payment_term_id_fk');
            $t->dropForeign('quotations_branch_id_fk');
        });
        if (Schema::hasIndex('quotations', 'quotations_customer_id_fk')) {
            Schema::table('quotations', fn (Blueprint $t) => $t->dropIndex('quotations_customer_id_fk'));
        }
        Schema::table('quotations', function (Blueprint $t) {
            $t->dropColumn(['business_model', 'inquiry_id', 'cost_sheet_id', 'currency_id', 'exchange_rate', 'base_total', 'incoterm_id', 'payment_term_id', 'valid_until', 'revision', 'branch_id']);
        });
    }
};
