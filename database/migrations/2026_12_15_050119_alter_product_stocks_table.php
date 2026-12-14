<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B5: product_stocks: colour, size, lot, bin, order and source of each movement; more movement types.
// lot_id and bin_id get their foreign keys in B9 (lots and bins are created in B7).
return new class extends Migration
{
    private array $oldTypes = ['purchase', 'settlement', 'sales', 'Opening'];

    private array $newTypes = ['purchase', 'settlement', 'sales', 'Opening', 'receive', 'issue', 'transfer', 'adjust', 'return'];

    public function up(): void
    {
        Schema::table('product_stocks', function (Blueprint $t) {
            $t->enum('type', $this->newTypes)->default('purchase')->change();
            $t->unsignedBigInteger('color_id')->nullable();
            $t->unsignedBigInteger('size_id')->nullable();
            $t->unsignedBigInteger('lot_id')->nullable()->index('product_stocks_lot_id_idx');
            $t->unsignedBigInteger('bin_id')->nullable()->index('product_stocks_bin_id_idx');
            $t->unsignedBigInteger('order_id')->nullable();
            $t->string('source_type', 191)->nullable();
            $t->unsignedBigInteger('source_id')->nullable();
            $t->index(['source_type', 'source_id'], 'product_stocks_source_idx');
            $t->foreign('product_id', 'product_stocks_product_id_fk')->references('id')->on('products')->restrictOnDelete();
            $t->foreign('color_id', 'product_stocks_color_id_fk')->references('id')->on('colors')->restrictOnDelete();
            $t->foreign('size_id', 'product_stocks_size_id_fk')->references('id')->on('sizes')->restrictOnDelete();
            $t->foreign('order_id', 'product_stocks_order_id_fk')->references('id')->on('orders')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('product_stocks', function (Blueprint $t) {
            foreach (['product_id', 'color_id', 'size_id', 'order_id'] as $c) {
                $t->dropForeign("product_stocks_{$c}_fk");
            }
            $t->dropIndex('product_stocks_source_idx');
            $t->dropIndex('product_stocks_lot_id_idx');
            $t->dropIndex('product_stocks_bin_id_idx');
        });
        Schema::table('product_stocks', function (Blueprint $t) {
            $t->dropColumn(['color_id', 'size_id', 'lot_id', 'bin_id', 'order_id', 'source_type', 'source_id']);
            $t->enum('type', $this->oldTypes)->default('purchase')->change();
        });
    }
};
