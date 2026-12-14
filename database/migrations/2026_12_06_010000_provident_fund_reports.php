<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Provident fund, step 2: profit to members gets its own expense account, and
 * the two new reports get their permission rows.
 *
 * Entries already posted are not moved here; `php artisan accounting:backfill`
 * restates any profit row onto the new account.
 */
return new class extends Migration
{
    private array $permissions = [
        'admin.providentfund.register'       => 'Provident Fund Contribution Register',
        'admin.providentfund.reconciliation' => 'Provident Fund Control Account',
    ];

    public function up(): void
    {
        if (Schema::hasTable('ledger_accounts') && DB::table('ledger_accounts')->exists()) {
            // Adds only what is missing from the chart.
            \App\Lib\ChartOfAccounts::sync(\App\Lib\FinancialYears::openingDate());
        }

        if (!Schema::hasTable('permissions') || !Schema::hasTable('permission_role')) {
            return;
        }

        foreach ($this->permissions as $code => $name) {
            $id = DB::table('permissions')->where('code', $code)->value('id')
                ?: DB::table('permissions')->insertGetId(['name' => $name, 'group' => 'Provident Fund', 'code' => $code]);

            foreach (\App\Lib\PermissionPolicy::rolesFor($code) as $roleId) {
                DB::table('permission_role')->updateOrInsert(['permission_id' => $id, 'role_id' => $roleId]);
            }
        }

        Cache::flush();
    }

    /** The ledger account stays: entries may be posted to it. */
    public function down(): void
    {
        if (!Schema::hasTable('permissions')) {
            return;
        }

        $ids = DB::table('permissions')->whereIn('code', array_keys($this->permissions))->pluck('id');
        DB::table('permission_role')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();

        Cache::flush();
    }
};
