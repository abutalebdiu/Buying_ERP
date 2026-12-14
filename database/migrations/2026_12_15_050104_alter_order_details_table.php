<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B5: order_details: style, factory, two prices, commission
// Only adds columns and foreign keys; no existing column is removed or renamed.
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_details', function (Blueprint $t) {
            $t->unsignedBigInteger('style_id')->nullable();
            $t->unsignedBigInteger('color_id')->nullable();
            $t->unsignedBigInteger('uom_id')->nullable();
            $t->decimal('buyer_price', 20, 4)->default(0);
            $t->unsignedBigInteger('factory_id')->nullable();
            $t->decimal('factory_price', 20, 4)->default(0);
            $t->string('commission_basis', 30)->nullable();
            $t->decimal('commission_rate', 18, 6)->default(0);
            $t->decimal('commission_amount', 20, 4)->default(0);
            $t->date('ship_on')->nullable();
            $t->foreign('order_id', 'order_details_order_id_fk')->references('id')->on('orders')->restrictOnDelete();
            $t->foreign('product_id', 'order_details_product_id_fk')->references('id')->on('products')->restrictOnDelete();
            $t->foreign('style_id', 'order_details_style_id_fk')->references('id')->on('styles')->restrictOnDelete();
            $t->foreign('color_id', 'order_details_color_id_fk')->references('id')->on('colors')->restrictOnDelete();
            $t->foreign('uom_id', 'order_details_uom_id_fk')->references('id')->on('uoms')->restrictOnDelete();
            $t->foreign('factory_id', 'order_details_factory_id_fk')->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('order_details', function (Blueprint $t) {
            $t->dropForeign('order_details_order_id_fk');
            $t->dropForeign('order_details_product_id_fk');
            $t->dropForeign('order_details_style_id_fk');
            $t->dropForeign('order_details_color_id_fk');
            $t->dropForeign('order_details_uom_id_fk');
            $t->dropForeign('order_details_factory_id_fk');
        });
        if (Schema::hasIndex('order_details', 'order_details_order_id_fk')) {
            Schema::table('order_details', fn (Blueprint $t) => $t->dropIndex('order_details_order_id_fk'));
        }
        if (Schema::hasIndex('order_details', 'order_details_product_id_fk')) {
            Schema::table('order_details', fn (Blueprint $t) => $t->dropIndex('order_details_product_id_fk'));
        }
        Schema::table('order_details', function (Blueprint $t) {
            $t->dropColumn(['style_id', 'color_id', 'uom_id', 'buyer_price', 'factory_id', 'factory_price', 'commission_basis', 'commission_rate', 'commission_amount', 'ship_on']);
        });
    }
};
