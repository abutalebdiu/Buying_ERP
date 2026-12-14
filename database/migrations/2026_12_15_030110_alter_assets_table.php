<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B3: assets: asset category, code, branch, cost centre
// Only adds columns and foreign keys; no existing column is removed or renamed.
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assets', function (Blueprint $t) {
            $t->unsignedBigInteger('asset_category_id')->nullable();
            $t->string('code', 30)->nullable();
            $t->unsignedBigInteger('branch_id')->nullable();
            $t->unsignedBigInteger('cost_center_id')->nullable();
            $t->string('location', 191)->nullable();
            $t->unique('code', 'assets_code_unique');
            $t->foreign('asset_category_id', 'assets_asset_category_id_fk')->references('id')->on('asset_categories')->restrictOnDelete();
            $t->foreign('branch_id', 'assets_branch_id_fk')->references('id')->on('branches')->restrictOnDelete();
            $t->foreign('cost_center_id', 'assets_cost_center_id_fk')->references('id')->on('cost_centers')->restrictOnDelete();
            $t->foreign('ledger_account_id', 'assets_ledger_account_id_fk')->references('id')->on('ledger_accounts')->restrictOnDelete();
            $t->foreign('account_id', 'assets_account_id_fk')->references('id')->on('accounts')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('assets', function (Blueprint $t) {
            $t->dropForeign('assets_asset_category_id_fk');
            $t->dropForeign('assets_branch_id_fk');
            $t->dropForeign('assets_cost_center_id_fk');
            $t->dropForeign('assets_ledger_account_id_fk');
            $t->dropForeign('assets_account_id_fk');
            $t->dropUnique('assets_code_unique');
        });
        if (Schema::hasIndex('assets', 'assets_ledger_account_id_fk')) {
            Schema::table('assets', fn (Blueprint $t) => $t->dropIndex('assets_ledger_account_id_fk'));
        }
        if (Schema::hasIndex('assets', 'assets_account_id_fk')) {
            Schema::table('assets', fn (Blueprint $t) => $t->dropIndex('assets_account_id_fk'));
        }
        Schema::table('assets', function (Blueprint $t) {
            $t->dropColumn(['asset_category_id', 'code', 'branch_id', 'cost_center_id', 'location']);
        });
    }
};
