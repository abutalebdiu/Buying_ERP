<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B5: customer_advances: currency
// Only adds columns and foreign keys; no existing column is removed or renamed.
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_advances', function (Blueprint $t) {
            $t->unsignedBigInteger('currency_id')->nullable();
            $t->decimal('exchange_rate', 18, 6)->default(1);
            $t->decimal('base_amount', 20, 2)->default(0);
            $t->foreign('customer_id', 'customer_advances_customer_id_fk')->references('id')->on('users')->restrictOnDelete();
            $t->foreign('account_id', 'customer_advances_account_id_fk')->references('id')->on('accounts')->restrictOnDelete();
            $t->foreign('currency_id', 'customer_advances_currency_id_fk')->references('id')->on('currencies')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('customer_advances', function (Blueprint $t) {
            $t->dropForeign('customer_advances_customer_id_fk');
            $t->dropForeign('customer_advances_account_id_fk');
            $t->dropForeign('customer_advances_currency_id_fk');
        });
        if (Schema::hasIndex('customer_advances', 'customer_advances_customer_id_fk')) {
            Schema::table('customer_advances', fn (Blueprint $t) => $t->dropIndex('customer_advances_customer_id_fk'));
        }
        if (Schema::hasIndex('customer_advances', 'customer_advances_account_id_fk')) {
            Schema::table('customer_advances', fn (Blueprint $t) => $t->dropIndex('customer_advances_account_id_fk'));
        }
        Schema::table('customer_advances', function (Blueprint $t) {
            $t->dropColumn(['currency_id', 'exchange_rate', 'base_amount']);
        });
    }
};
