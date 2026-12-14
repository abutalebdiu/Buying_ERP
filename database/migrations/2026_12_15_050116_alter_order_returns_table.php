<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B5: order_returns: currency, buyer claim link
// Only adds columns and foreign keys; no existing column is removed or renamed.
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_returns', function (Blueprint $t) {
            $t->unsignedBigInteger('currency_id')->nullable();
            $t->decimal('exchange_rate', 18, 6)->default(1);
            $t->unsignedBigInteger('buyer_claim_id')->nullable();
            $t->foreign('currency_id', 'order_returns_currency_id_fk')->references('id')->on('currencies')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('order_returns', function (Blueprint $t) {
            $t->dropForeign('order_returns_currency_id_fk');
        });
        Schema::table('order_returns', function (Blueprint $t) {
            $t->dropColumn(['currency_id', 'exchange_rate', 'buyer_claim_id']);
        });
    }
};
