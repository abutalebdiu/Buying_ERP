<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Without a permission row a new route is denied to everyone but admin 1. */
return new class extends Migration
{
    private array $permissions = [
        'admin.customers.ledger'   => ['Customers Ledger', 'Customers'],
        'admin.reports.collection' => ['Reports Sales Collection', 'Reports'],
    ];

    public function up(): void
    {
        if (!Schema::hasTable('permissions') || !Schema::hasTable('permission_role')) {
            return;
        }

        $roles = DB::table('roles')->pluck('id');

        foreach ($this->permissions as $code => [$name, $group]) {
            $id = DB::table('permissions')->where('code', $code)->value('id')
                ?: DB::table('permissions')->insertGetId(['name' => $name, 'group' => $group, 'code' => $code]);

            foreach ($roles as $roleId) {
                DB::table('permission_role')->updateOrInsert(['permission_id' => $id, 'role_id' => $roleId]);
            }
        }

        Cache::flush();
    }

    public function down(): void
    {
        if (Schema::hasTable('permissions') && Schema::hasTable('permission_role')) {
            $ids = DB::table('permissions')->whereIn('code', array_keys($this->permissions))->pluck('id');
            DB::table('permission_role')->whereIn('permission_id', $ids)->delete();
            DB::table('permissions')->whereIn('id', $ids)->delete();
        }
    }
};
