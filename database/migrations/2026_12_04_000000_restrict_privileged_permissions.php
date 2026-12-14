<?php

use App\Lib\PermissionPolicy;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * B3 of docs/audit-2026-11-30.md — take the restricted permissions away from
 * every role but the top one.
 *
 * `App\Lib\PermissionPolicy` says which those are and why. This applies it once
 * to the rows that exist; the three code guards added alongside it stop the two
 * escalation paths regardless of what the table says, and
 * `audit_security.php` reports a `high` if the table drifts back.
 *
 * `down()` restores the grants, because the audit's own framing was right about
 * one thing: who may delete a payment is the owner's decision, and an
 * irreversible migration is a poor way to hold a decision.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('permissions') || !Schema::hasTable('permission_role')) {
            return;
        }

        $before = DB::table('permission_role')->where('role_id', '!=', PermissionPolicy::SUPER_ROLE)->count();
        $removed = PermissionPolicy::enforce();

        // Every restricted code must still be held by the top role, or the
        // screen becomes unreachable for the admins who are supposed to use it
        // (only admin id 1 bypasses the check; ids 4, 5, 6 and 12 are on role 1
        // and do not).
        $ids = DB::table('permissions')->whereIn('code', array_keys(PermissionPolicy::restricted()))->pluck('id');
        foreach ($ids as $id) {
            DB::table('permission_role')->updateOrInsert([
                'permission_id' => $id,
                'role_id'       => PermissionPolicy::SUPER_ROLE,
            ]);
        }

        Cache::flush();

        echo "  restricted permissions: {$ids->count()}\n";
        echo "  grants removed from other roles: {$removed} (of {$before})\n";
    }

    public function down(): void
    {
        if (!Schema::hasTable('permissions') || !Schema::hasTable('permission_role')) {
            return;
        }

        $ids = DB::table('permissions')->whereIn('code', array_keys(PermissionPolicy::restricted()))->pluck('id');

        foreach (DB::table('roles')->pluck('id') as $roleId) {
            foreach ($ids as $id) {
                DB::table('permission_role')->updateOrInsert(['permission_id' => $id, 'role_id' => $roleId]);
            }
        }

        Cache::flush();
    }
};
