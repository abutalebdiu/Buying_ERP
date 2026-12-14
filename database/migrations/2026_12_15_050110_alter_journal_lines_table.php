<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B5: journal_lines: foreign currency amounts, cost centre, order
// Only adds columns and foreign keys; no existing column is removed or renamed.
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('journal_lines', function (Blueprint $t) {
            $t->unsignedBigInteger('currency_id')->nullable();
            $t->decimal('fc_debit', 20, 4)->default(0);
            $t->decimal('fc_credit', 20, 4)->default(0);
            $t->decimal('exchange_rate', 18, 6)->default(1);
            $t->unsignedBigInteger('cost_center_id')->nullable();
            $t->unsignedBigInteger('order_id')->nullable();
            $t->foreign('journal_entry_id', 'journal_lines_journal_entry_id_fk')->references('id')->on('journal_entries')->restrictOnDelete();
            $t->foreign('ledger_account_id', 'journal_lines_ledger_account_id_fk')->references('id')->on('ledger_accounts')->restrictOnDelete();
            $t->foreign('currency_id', 'journal_lines_currency_id_fk')->references('id')->on('currencies')->restrictOnDelete();
            $t->foreign('cost_center_id', 'journal_lines_cost_center_id_fk')->references('id')->on('cost_centers')->restrictOnDelete();
            $t->foreign('order_id', 'journal_lines_order_id_fk')->references('id')->on('orders')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('journal_lines', function (Blueprint $t) {
            $t->dropForeign('journal_lines_journal_entry_id_fk');
            $t->dropForeign('journal_lines_ledger_account_id_fk');
            $t->dropForeign('journal_lines_currency_id_fk');
            $t->dropForeign('journal_lines_cost_center_id_fk');
            $t->dropForeign('journal_lines_order_id_fk');
        });
        if (Schema::hasIndex('journal_lines', 'journal_lines_journal_entry_id_fk')) {
            Schema::table('journal_lines', fn (Blueprint $t) => $t->dropIndex('journal_lines_journal_entry_id_fk'));
        }
        if (Schema::hasIndex('journal_lines', 'journal_lines_ledger_account_id_fk')) {
            Schema::table('journal_lines', fn (Blueprint $t) => $t->dropIndex('journal_lines_ledger_account_id_fk'));
        }
        Schema::table('journal_lines', function (Blueprint $t) {
            $t->dropColumn(['currency_id', 'fc_debit', 'fc_credit', 'exchange_rate', 'cost_center_id', 'order_id']);
        });
    }
};
