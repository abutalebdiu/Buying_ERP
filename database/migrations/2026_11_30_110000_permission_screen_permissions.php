<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Audit fix A1, second part — see docs/audit-2026-11-30.md.
 *
 * The permission screen itself had no permission rows, so it was Admin-only
 * by accident rather than by decision: `AdminPermissionMiddleware` denies
 * anything it cannot find. Admin-only is the right answer — deciding who can
 * do what is not a staff job — but it should say so, and a staff admin should
 * not be shown a menu item that refuses them.
 */
return new class extends Migration
{
    private array $permissions = [
        'admin.permissions.index'  => 'Role Permissions',
        'admin.permissions.update' => 'Role Permissions Update',
    ];

    public function up(): void
    {
        if (!Schema::hasTable('permissions') || !Schema::hasTable('permission_role')) {
            return;
        }

        $adminRole = DB::table('admins')->where('id', 1)->value('role_id') ?: 1;

        foreach ($this->permissions as $code => $name) {
            $id = DB::table('permissions')->where('code', $code)->value('id')
                ?: DB::table('permissions')->insertGetId(['name' => $name, 'group' => 'Role', 'code' => $code]);

            DB::table('permission_role')->updateOrInsert(['permission_id' => $id, 'role_id' => $adminRole]);
        }

        Cache::flush();
    }

    public function down(): void
    {
        if (!Schema::hasTable('permissions')) {
            return;
        }

        $ids = DB::table('permissions')->whereIn('code', array_keys($this->permissions))->pluck('id');
        DB::table('permission_role')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();
    }
};
