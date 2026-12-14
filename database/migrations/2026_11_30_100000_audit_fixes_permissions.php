<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Audit fix A1 and A4 — see docs/audit-2026-11-30.md.
 *
 * `admin.depreciation.update` was added in Step 7 without a permission row, so
 * it was denied to everyone but admin id 1. The notification routes become
 * POST in the same change and need rows under their new names.
 */
return new class extends Migration
{
    private array $permissions = [
        'admin.depreciation.update'   => 'Asset Depreciation Setup',
        'admin.notification.read'     => 'Notification Read',
        'admin.notifications.readAll' => 'Notifications Read All',
    ];

    public function up(): void
    {
        if (!Schema::hasTable('permissions') || !Schema::hasTable('permission_role')) {
            return;
        }

        $roles = DB::table('roles')->pluck('id');

        foreach ($this->permissions as $code => $name) {
            $id = DB::table('permissions')->where('code', $code)->value('id')
                ?: DB::table('permissions')->insertGetId([
                    'name'  => $name,
                    'group' => str_contains($code, 'depreciation') ? 'Fixed Assets' : 'Admin',
                    'code'  => $code,
                ]);

            foreach ($roles as $roleId) {
                DB::table('permission_role')->updateOrInsert(['permission_id' => $id, 'role_id' => $roleId]);
            }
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
