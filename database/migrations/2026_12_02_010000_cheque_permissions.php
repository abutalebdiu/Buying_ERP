<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Step 4 of docs/service-and-banking-plan.md — the cheque register. */
return new class extends Migration
{
    private array $permissions = [
        'admin.cheque.index'     => 'Cheque Register',
        'admin.cheque.show'      => 'Cheque Details',
        'admin.cheque.deposit'   => 'Cheque Deposit',
        'admin.cheque.clear'     => 'Cheque Clear',
        'admin.cheque.bounce'    => 'Cheque Bounce',
        'admin.cheque.cancel'    => 'Cheque Cancel',
        'admin.cheque.reopen'    => 'Cheque Reopen',
        'admin.cheque.settled'   => 'Cheque Reversal Settled',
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
