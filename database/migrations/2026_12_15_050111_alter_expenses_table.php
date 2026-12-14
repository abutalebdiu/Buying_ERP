<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B5: expenses: branch, cost centre, currency, buyer visit
// Only adds columns and foreign keys; no existing column is removed or renamed.
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('expenses', function (Blueprint $t) {
            $t->unsignedBigInteger('branch_id')->nullable();
            $t->unsignedBigInteger('cost_center_id')->nullable();
            $t->unsignedBigInteger('currency_id')->nullable();
            $t->decimal('exchange_rate', 18, 6)->default(1);
            $t->decimal('base_amount', 20, 2)->default(0);
            $t->unsignedBigInteger('buyer_visit_id')->nullable();
            $t->foreign('category_id', 'expenses_category_id_fk')->references('id')->on('expense_categories')->restrictOnDelete();
            $t->foreign('order_id', 'expenses_order_id_fk')->references('id')->on('orders')->restrictOnDelete();
            $t->foreign('branch_id', 'expenses_branch_id_fk')->references('id')->on('branches')->restrictOnDelete();
            $t->foreign('cost_center_id', 'expenses_cost_center_id_fk')->references('id')->on('cost_centers')->restrictOnDelete();
            $t->foreign('currency_id', 'expenses_currency_id_fk')->references('id')->on('currencies')->restrictOnDelete();
            $t->foreign('buyer_visit_id', 'expenses_buyer_visit_id_fk')->references('id')->on('buyer_visits')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $t) {
            $t->dropForeign('expenses_category_id_fk');
            $t->dropForeign('expenses_order_id_fk');
            $t->dropForeign('expenses_branch_id_fk');
            $t->dropForeign('expenses_cost_center_id_fk');
            $t->dropForeign('expenses_currency_id_fk');
            $t->dropForeign('expenses_buyer_visit_id_fk');
        });
        if (Schema::hasIndex('expenses', 'expenses_category_id_fk')) {
            Schema::table('expenses', fn (Blueprint $t) => $t->dropIndex('expenses_category_id_fk'));
        }
        if (Schema::hasIndex('expenses', 'expenses_order_id_fk')) {
            Schema::table('expenses', fn (Blueprint $t) => $t->dropIndex('expenses_order_id_fk'));
        }
        Schema::table('expenses', function (Blueprint $t) {
            $t->dropColumn(['branch_id', 'cost_center_id', 'currency_id', 'exchange_rate', 'base_amount', 'buyer_visit_id']);
        });
    }
};
