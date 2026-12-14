<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B5: supplier_advances: currency
// Only adds columns and foreign keys; no existing column is removed or renamed.
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('supplier_advances', function (Blueprint $t) {
            $t->unsignedBigInteger('currency_id')->nullable();
            $t->decimal('exchange_rate', 18, 6)->default(1);
            $t->decimal('base_amount', 20, 2)->default(0);
            $t->foreign('supplier_id', 'supplier_advances_supplier_id_fk')->references('id')->on('users')->restrictOnDelete();
            $t->foreign('account_id', 'supplier_advances_account_id_fk')->references('id')->on('accounts')->restrictOnDelete();
            $t->foreign('currency_id', 'supplier_advances_currency_id_fk')->references('id')->on('currencies')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('supplier_advances', function (Blueprint $t) {
            $t->dropForeign('supplier_advances_supplier_id_fk');
            $t->dropForeign('supplier_advances_account_id_fk');
            $t->dropForeign('supplier_advances_currency_id_fk');
        });
        if (Schema::hasIndex('supplier_advances', 'supplier_advances_supplier_id_fk')) {
            Schema::table('supplier_advances', fn (Blueprint $t) => $t->dropIndex('supplier_advances_supplier_id_fk'));
        }
        if (Schema::hasIndex('supplier_advances', 'supplier_advances_account_id_fk')) {
            Schema::table('supplier_advances', fn (Blueprint $t) => $t->dropIndex('supplier_advances_account_id_fk'));
        }
        Schema::table('supplier_advances', function (Blueprint $t) {
            $t->dropColumn(['currency_id', 'exchange_rate', 'base_amount']);
        });
    }
};
