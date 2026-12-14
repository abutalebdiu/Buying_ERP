<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B5: cheques: currency
// Only adds columns and foreign keys; no existing column is removed or renamed.
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cheques', function (Blueprint $t) {
            $t->unsignedBigInteger('currency_id')->nullable();
            $t->foreign('account_id', 'cheques_account_id_fk')->references('id')->on('accounts')->restrictOnDelete();
            $t->foreign('currency_id', 'cheques_currency_id_fk')->references('id')->on('currencies')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('cheques', function (Blueprint $t) {
            $t->dropForeign('cheques_account_id_fk');
            $t->dropForeign('cheques_currency_id_fk');
        });
        if (Schema::hasIndex('cheques', 'cheques_account_id_fk')) {
            Schema::table('cheques', fn (Blueprint $t) => $t->dropIndex('cheques_account_id_fk'));
        }
        Schema::table('cheques', function (Blueprint $t) {
            $t->dropColumn(['currency_id']);
        });
    }
};
