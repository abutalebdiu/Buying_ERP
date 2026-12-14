<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 1210 Equipment is the account a fixed asset sits in until it is given a class of its own
 * (`ChartOfAccounts::FIXED_ASSETS`, used by the cash journal, `Asset::ledgerAccountId()` and `Depreciation`).
 *
 * The chart's rule is that every account the engine looks up by code is a system account, so it cannot be
 * re-typed or deleted out from under the code that depends on it. 1210 became one with ACC-02 and was not marked.
 * `ChartOfAccounts::sync()` never edits a row that already exists, so the live chart is corrected here, and
 * the definition used for new installs says the same.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ledger_accounts')) {
            DB::table('ledger_accounts')->where('code', '1210')->update(['is_system' => 1]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('ledger_accounts')) {
            DB::table('ledger_accounts')->where('code', '1210')->update(['is_system' => 0]);
        }
    }
};
