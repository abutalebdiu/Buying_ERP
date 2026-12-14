<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B3: ledger_accounts: foreign-currency ledgers
// Only adds columns and foreign keys; no existing column is removed or renamed.
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ledger_accounts', function (Blueprint $t) {
            $t->unsignedBigInteger('currency_id')->nullable();
            $t->boolean('cost_center_required')->default(false);
            $t->foreign('parent_id', 'ledger_accounts_parent_id_fk')->references('id')->on('ledger_accounts')->restrictOnDelete();
            $t->foreign('currency_id', 'ledger_accounts_currency_id_fk')->references('id')->on('currencies')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('ledger_accounts', function (Blueprint $t) {
            $t->dropForeign('ledger_accounts_parent_id_fk');
            $t->dropForeign('ledger_accounts_currency_id_fk');
        });
        if (Schema::hasIndex('ledger_accounts', 'ledger_accounts_parent_id_fk')) {
            Schema::table('ledger_accounts', fn (Blueprint $t) => $t->dropIndex('ledger_accounts_parent_id_fk'));
        }
        Schema::table('ledger_accounts', function (Blueprint $t) {
            $t->dropColumn(['currency_id', 'cost_center_required']);
        });
    }
};
