<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B5: purchses: purchase type, order link, currency
// Only adds columns and foreign keys; no existing column is removed or renamed.
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchses', function (Blueprint $t) {
            $t->string('purchase_type', 30)->nullable()->default('material');
            $t->unsignedBigInteger('order_id')->nullable();
            $t->unsignedBigInteger('currency_id')->nullable();
            $t->decimal('exchange_rate', 18, 6)->default(1);
            $t->decimal('base_total', 20, 2)->default(0);
            $t->unsignedBigInteger('branch_id')->nullable();
            $t->unsignedBigInteger('cost_center_id')->nullable();
            $t->foreign('supplier_id', 'purchses_supplier_id_fk')->references('id')->on('users')->restrictOnDelete();
            $t->foreign('order_id', 'purchses_order_id_fk')->references('id')->on('orders')->restrictOnDelete();
            $t->foreign('currency_id', 'purchses_currency_id_fk')->references('id')->on('currencies')->restrictOnDelete();
            $t->foreign('branch_id', 'purchses_branch_id_fk')->references('id')->on('branches')->restrictOnDelete();
            $t->foreign('cost_center_id', 'purchses_cost_center_id_fk')->references('id')->on('cost_centers')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('purchses', function (Blueprint $t) {
            $t->dropForeign('purchses_supplier_id_fk');
            $t->dropForeign('purchses_order_id_fk');
            $t->dropForeign('purchses_currency_id_fk');
            $t->dropForeign('purchses_branch_id_fk');
            $t->dropForeign('purchses_cost_center_id_fk');
        });
        if (Schema::hasIndex('purchses', 'purchses_supplier_id_fk')) {
            Schema::table('purchses', fn (Blueprint $t) => $t->dropIndex('purchses_supplier_id_fk'));
        }
        Schema::table('purchses', function (Blueprint $t) {
            $t->dropColumn(['purchase_type', 'order_id', 'currency_id', 'exchange_rate', 'base_total', 'branch_id', 'cost_center_id']);
        });
    }
};
