<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B5: journal_entries: branch and source currency
// Only adds columns and foreign keys; no existing column is removed or renamed.
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('journal_entries', function (Blueprint $t) {
            $t->unsignedBigInteger('branch_id')->nullable();
            $t->unsignedBigInteger('currency_id')->nullable();
            $t->decimal('exchange_rate', 18, 6)->default(1);
            $t->foreign('financial_year_id', 'journal_entries_financial_year_id_fk')->references('id')->on('financial_years')->restrictOnDelete();
            $t->foreign('posted_by', 'journal_entries_posted_by_fk')->references('id')->on('admins')->restrictOnDelete();
            $t->foreign('reverses_entry_id', 'journal_entries_reverses_entry_id_fk')->references('id')->on('journal_entries')->restrictOnDelete();
            $t->foreign('branch_id', 'journal_entries_branch_id_fk')->references('id')->on('branches')->restrictOnDelete();
            $t->foreign('currency_id', 'journal_entries_currency_id_fk')->references('id')->on('currencies')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('journal_entries', function (Blueprint $t) {
            $t->dropForeign('journal_entries_financial_year_id_fk');
            $t->dropForeign('journal_entries_posted_by_fk');
            $t->dropForeign('journal_entries_reverses_entry_id_fk');
            $t->dropForeign('journal_entries_branch_id_fk');
            $t->dropForeign('journal_entries_currency_id_fk');
        });
        if (Schema::hasIndex('journal_entries', 'journal_entries_financial_year_id_fk')) {
            Schema::table('journal_entries', fn (Blueprint $t) => $t->dropIndex('journal_entries_financial_year_id_fk'));
        }
        if (Schema::hasIndex('journal_entries', 'journal_entries_posted_by_fk')) {
            Schema::table('journal_entries', fn (Blueprint $t) => $t->dropIndex('journal_entries_posted_by_fk'));
        }
        if (Schema::hasIndex('journal_entries', 'journal_entries_reverses_entry_id_fk')) {
            Schema::table('journal_entries', fn (Blueprint $t) => $t->dropIndex('journal_entries_reverses_entry_id_fk'));
        }
        Schema::table('journal_entries', function (Blueprint $t) {
            $t->dropColumn(['branch_id', 'currency_id', 'exchange_rate']);
        });
    }
};
