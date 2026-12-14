<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Step 5 of docs/service-and-banking-plan.md — bank reconciliation. */
return new class extends Migration
{
    private array $permissions = [
        'admin.reconciliation.index'   => 'Bank Reconciliation',
        'admin.reconciliation.create'  => 'Bank Reconciliation Start',
        'admin.reconciliation.store'   => 'Bank Reconciliation Store',
        'admin.reconciliation.show'    => 'Bank Reconciliation Worksheet',
        'admin.reconciliation.update'  => 'Bank Reconciliation Save',
        'admin.reconciliation.close'   => 'Bank Reconciliation Close',
        'admin.reconciliation.reopen'  => 'Bank Reconciliation Reopen',
        'admin.reconciliation.destroy' => 'Bank Reconciliation Delete',
    ];

    public function up(): void
    {
        if (!Schema::hasTable('permissions') || !Schema::hasTable('permission_role')) {
            return;
        }

        $roles = DB::table('roles')->pluck('id');

        foreach ($this->permissions as $code => $name) {
            $id = DB::table('permissions')->where('code', $code)->value('id')
                ?: DB::table('permissions')->insertGetId(['name' => $name, 'group' => 'Accounts', 'code' => $code]);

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

        Cache::flush();
    }
};
