<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Room for a real NID number, and permissions for departments and portal access. */
return new class extends Migration
{
    private array $permissions = [
        'admin.department.index'   => ['Department List', 'Department'],
        'admin.department.store'   => ['Department Store', 'Department'],
        'admin.department.update'  => ['Department Update', 'Department'],
        'admin.department.destroy' => ['Department Destroy', 'Department'],
        'admin.employee.portal'    => ['Employee Open Portal', 'Employee'],
    ];

    public function up(): void
    {
        // int(11) stops at 2,147,483,647; an NID has 10, 13 or 17 digits.
        if (Schema::hasColumn('employees', 'nid')) {
            Schema::table('employees', fn (Blueprint $t) => $t->string('nid', 20)->nullable()->change());
        }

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
        if (Schema::hasTable('permissions')) {
            $ids = DB::table('permissions')->whereIn('code', array_keys($this->permissions))->pluck('id');
            DB::table('permission_role')->whereIn('permission_id', $ids)->delete();
            DB::table('permissions')->whereIn('id', $ids)->delete();
        }
    }
};
