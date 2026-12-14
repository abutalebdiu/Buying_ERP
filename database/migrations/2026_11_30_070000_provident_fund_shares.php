<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Step 9 of docs/accounting-plan.md — the two sides of the provident fund.
 *
 * Until now a member's balance was one number, so nobody could say how much of
 * it was their own money and how much the company's. `share` splits every row,
 * and profit is credited to each side separately so each earns on its own
 * balance.
 *
 * Backfilling is unambiguous for the rows that say what they are: an
 * `employee` row is the member's, an `employer` row is the company's. An
 * `opening` row brought in from before this system cannot be guessed at, so it
 * is left as the member's and flagged on the screen for somebody to split.
 */
return new class extends Migration
{
    private array $permissions = [
        'admin.providentfund.fundstatement' => 'Provident Fund Statement',
        'admin.providentfund.forfeitForm'   => 'Provident Fund Forfeiture Form',
        'admin.providentfund.forfeit'       => 'Provident Fund Forfeiture',
    ];

    public function up(): void
    {
        if (Schema::hasTable('provident_fund_transactions')
            && !Schema::hasColumn('provident_fund_transactions', 'share')) {
            Schema::table('provident_fund_transactions', function (Blueprint $table) {
                $table->enum('share', ['employee', 'employer'])->default('employee')->after('type')->index();
            });

            // What the row already says it is.
            DB::table('provident_fund_transactions')->where('type', 'employer')->update(['share' => 'employer']);
            DB::table('provident_fund_transactions')->whereIn('type', ['employee', 'opening'])->update(['share' => 'employee']);

            // A withdrawal or an old profit row covers both sides at once;
            // leaving them on the member's side keeps the total right, and the
            // fund statement says which rows were never split.
        }

        if (Schema::hasTable('general_settings') && !Schema::hasColumn('general_settings', 'pf_employer_vesting_months')) {
            Schema::table('general_settings', function (Blueprint $table) {
                // How long before the company's share is really the member's.
                $table->unsignedInteger('pf_employer_vesting_months')->default(0);
            });
        }

        if (!Schema::hasTable('permissions') || !Schema::hasTable('permission_role')) {
            return;
        }

        $roles = DB::table('roles')->pluck('id');

        foreach ($this->permissions as $code => $name) {
            $id = DB::table('permissions')->where('code', $code)->value('id')
                ?: DB::table('permissions')->insertGetId(['name' => $name, 'group' => 'Provident Fund', 'code' => $code]);

            foreach ($roles as $roleId) {
                DB::table('permission_role')->updateOrInsert(['permission_id' => $id, 'role_id' => $roleId]);
            }
        }

        Cache::flush();
    }

    public function down(): void
    {
        if (Schema::hasTable('permissions')) {
            $ids = DB::table('permissions')->whereIn('code', array_keys($this->permissions))->pluck('id');
            DB::table('permission_role')->whereIn('permission_id', $ids)->delete();
            DB::table('permissions')->whereIn('id', $ids)->delete();
        }

        if (Schema::hasColumn('provident_fund_transactions', 'share')) {
            Schema::table('provident_fund_transactions', fn (Blueprint $t) => $t->dropColumn('share'));
        }

        if (Schema::hasColumn('general_settings', 'pf_employer_vesting_months')) {
            Schema::table('general_settings', fn (Blueprint $t) => $t->dropColumn('pf_employer_vesting_months'));
        }
    }
};
