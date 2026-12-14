<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B5: order_payments: currency, bank charges, realization and commission receipt links
// Only adds columns and foreign keys; no existing column is removed or renamed.
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_payments', function (Blueprint $t) {
            $t->unsignedBigInteger('currency_id')->nullable();
            $t->decimal('exchange_rate', 18, 6)->default(1);
            $t->decimal('base_amount', 20, 2)->default(0);
            $t->decimal('bank_charges', 20, 2)->default(0);
            $t->unsignedBigInteger('realization_id')->nullable();
            $t->unsignedBigInteger('commission_receipt_id')->nullable();
            $t->foreign('order_id', 'order_payments_order_id_fk')->references('id')->on('orders')->restrictOnDelete();
            $t->foreign('customer_id', 'order_payments_customer_id_fk')->references('id')->on('users')->restrictOnDelete();
            $t->foreign('account_id', 'order_payments_account_id_fk')->references('id')->on('accounts')->restrictOnDelete();
            $t->foreign('currency_id', 'order_payments_currency_id_fk')->references('id')->on('currencies')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('order_payments', function (Blueprint $t) {
            $t->dropForeign('order_payments_order_id_fk');
            $t->dropForeign('order_payments_customer_id_fk');
            $t->dropForeign('order_payments_account_id_fk');
            $t->dropForeign('order_payments_currency_id_fk');
        });
        if (Schema::hasIndex('order_payments', 'order_payments_order_id_fk')) {
            Schema::table('order_payments', fn (Blueprint $t) => $t->dropIndex('order_payments_order_id_fk'));
        }
        if (Schema::hasIndex('order_payments', 'order_payments_customer_id_fk')) {
            Schema::table('order_payments', fn (Blueprint $t) => $t->dropIndex('order_payments_customer_id_fk'));
        }
        if (Schema::hasIndex('order_payments', 'order_payments_account_id_fk')) {
            Schema::table('order_payments', fn (Blueprint $t) => $t->dropIndex('order_payments_account_id_fk'));
        }
        Schema::table('order_payments', function (Blueprint $t) {
            $t->dropColumn(['currency_id', 'exchange_rate', 'base_amount', 'bank_charges', 'realization_id', 'commission_receipt_id']);
        });
    }
};
