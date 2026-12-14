<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Step 11 of docs/accounting-plan.md — closing a financial year.
 *
 * Closing and reopening go to the Admin role only: closing locks a year
 * against every posting, and reopening undoes a year somebody has probably
 * already reported on.
 */
return new class extends Migration
{
    private array $readPermissions = [
        'admin.yearend.index'     => 'Year End Closing',
        'admin.yearend.statement' => 'Closing Statement',
    ];

    private array $writePermissions = [
        'admin.yearend.close'  => 'Close Financial Year',
        'admin.yearend.reopen' => 'Reopen Financial Year',
    ];

    public function up(): void
    {
        if (!Schema::hasTable('permissions') || !Schema::hasTable('permission_role')) {
            return;
        }

        $this->grant($this->readPermissions, DB::table('roles')->pluck('id')->all());
        $this->grant($this->writePermissions, [DB::table('admins')->where('id', 1)->value('role_id') ?: 1]);

        Cache::flush();
    }

    private function grant(array $permissions, array $roles): void
    {
        foreach ($permissions as $code => $name) {
            $id = DB::table('permissions')->where('code', $code)->value('id')
                ?: DB::table('permissions')->insertGetId(['name' => $name, 'group' => 'Year End', 'code' => $code]);

            foreach ($roles as $roleId) {
                DB::table('permission_role')->updateOrInsert(['permission_id' => $id, 'role_id' => $roleId]);
            }
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('permissions')) {
            return;
        }

        $codes = array_merge(array_keys($this->readPermissions), array_keys($this->writePermissions));
        $ids   = DB::table('permissions')->whereIn('code', $codes)->pluck('id');
        DB::table('permission_role')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();
    }
};
