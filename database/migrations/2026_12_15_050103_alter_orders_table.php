<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B5: orders: business model, money path, currency, terms, frozen commission
// Only adds columns and foreign keys; no existing column is removed or renamed.
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $t) {
            $t->string('business_model', 30)->nullable()->default('agency');
            $t->string('money_path', 30)->nullable()->default('pass_through');
            $t->unsignedBigInteger('season_id')->nullable();
            $t->unsignedBigInteger('buyer_brand_id')->nullable();
            $t->unsignedBigInteger('merchandiser_id')->nullable();
            $t->unsignedBigInteger('currency_id')->nullable();
            $t->decimal('exchange_rate', 18, 6)->default(1);
            $t->decimal('base_total', 20, 2)->default(0);
            $t->unsignedBigInteger('incoterm_id')->nullable();
            $t->unsignedBigInteger('payment_term_id')->nullable();
            $t->unsignedBigInteger('loading_port_id')->nullable();
            $t->unsignedBigInteger('destination_port_id')->nullable();
            $t->string('ship_mode', 30)->nullable();
            $t->decimal('tolerance_pct', 7, 4)->default(0);
            $t->integer('revision')->nullable();
            $t->unsignedBigInteger('commission_agreement_id')->nullable();
            $t->string('commission_basis', 30)->nullable();
            $t->decimal('commission_rate', 18, 6)->default(0);
            $t->dateTime('confirmed_at')->nullable();
            $t->unsignedBigInteger('confirmed_by')->nullable();
            $t->string('order_status', 30)->nullable()->default('Draft');
            $t->unsignedBigInteger('branch_id')->nullable();
            $t->unsignedBigInteger('cost_center_id')->nullable();
            $t->foreign('customer_id', 'orders_customer_id_fk')->references('id')->on('users')->restrictOnDelete();
            $t->foreign('season_id', 'orders_season_id_fk')->references('id')->on('seasons')->restrictOnDelete();
            $t->foreign('buyer_brand_id', 'orders_buyer_brand_id_fk')->references('id')->on('buyer_brands')->restrictOnDelete();
            $t->foreign('merchandiser_id', 'orders_merchandiser_id_fk')->references('id')->on('employees')->restrictOnDelete();
            $t->foreign('currency_id', 'orders_currency_id_fk')->references('id')->on('currencies')->restrictOnDelete();
            $t->foreign('incoterm_id', 'orders_incoterm_id_fk')->references('id')->on('incoterms')->restrictOnDelete();
            $t->foreign('payment_term_id', 'orders_payment_term_id_fk')->references('id')->on('payment_terms')->restrictOnDelete();
            $t->foreign('loading_port_id', 'orders_loading_port_id_fk')->references('id')->on('ports')->restrictOnDelete();
            $t->foreign('destination_port_id', 'orders_destination_port_id_fk')->references('id')->on('ports')->restrictOnDelete();
            $t->foreign('commission_agreement_id', 'orders_commission_agreement_id_fk')->references('id')->on('commission_agreements')->restrictOnDelete();
            $t->foreign('branch_id', 'orders_branch_id_fk')->references('id')->on('branches')->restrictOnDelete();
            $t->foreign('cost_center_id', 'orders_cost_center_id_fk')->references('id')->on('cost_centers')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $t) {
            $t->dropForeign('orders_customer_id_fk');
            $t->dropForeign('orders_season_id_fk');
            $t->dropForeign('orders_buyer_brand_id_fk');
            $t->dropForeign('orders_merchandiser_id_fk');
            $t->dropForeign('orders_currency_id_fk');
            $t->dropForeign('orders_incoterm_id_fk');
            $t->dropForeign('orders_payment_term_id_fk');
            $t->dropForeign('orders_loading_port_id_fk');
            $t->dropForeign('orders_destination_port_id_fk');
            $t->dropForeign('orders_commission_agreement_id_fk');
            $t->dropForeign('orders_branch_id_fk');
            $t->dropForeign('orders_cost_center_id_fk');
        });
        if (Schema::hasIndex('orders', 'orders_customer_id_fk')) {
            Schema::table('orders', fn (Blueprint $t) => $t->dropIndex('orders_customer_id_fk'));
        }
        Schema::table('orders', function (Blueprint $t) {
            $t->dropColumn(['business_model', 'money_path', 'season_id', 'buyer_brand_id', 'merchandiser_id', 'currency_id', 'exchange_rate', 'base_total', 'incoterm_id', 'payment_term_id', 'loading_port_id', 'destination_port_id', 'ship_mode', 'tolerance_pct', 'revision', 'commission_agreement_id', 'commission_basis', 'commission_rate', 'confirmed_at', 'confirmed_by', 'order_status', 'branch_id', 'cost_center_id']);
        });
    }
};
