<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * FUN-01: `histories` had no `status`, `attachment` or counters, so every Send Mail save failed on
 * an unknown column and the screen answered "Mail send fail".
 * SEC-04 / SEC-11: permission rows for the two routes this change adds. `admin.cache.clear` is on
 * PermissionPolicy::PRIVILEGED, so only the top role gets it; `admin.employee.attachment` goes to
 * exactly the roles that already hold `admin.employee.show` and nobody else.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('histories')) {
            Schema::table('histories', function (Blueprint $table) {
                if (!Schema::hasColumn('histories', 'status')) {
                    $table->unsignedTinyInteger('status')->default(0)->after('template_code');
                }
                if (!Schema::hasColumn('histories', 'attachment')) {
                    $table->text('attachment')->nullable()->after('status');
                }
                if (!Schema::hasColumn('histories', 'sent_count')) {
                    $table->unsignedInteger('sent_count')->default(0)->after('attachment');
                }
                if (!Schema::hasColumn('histories', 'failed_count')) {
                    $table->unsignedInteger('failed_count')->default(0)->after('sent_count');
                }
            });
        }

        if (!Schema::hasTable('permissions') || !Schema::hasTable('permission_role')) {
            return;
        }

        $rows = [
            'admin.cache.clear'         => ['Clear Cache', 'Settings'],
            'admin.employee.attachment' => ['Employee CV Download', 'Employees'],
        ];

        foreach ($rows as $code => [$name, $group]) {
            $id = DB::table('permissions')->where('code', $code)->value('id')
                ?: DB::table('permissions')->insertGetId(['name' => $name, 'group' => $group, 'code' => $code]);

            if ($code === 'admin.employee.attachment') {
                $showId = DB::table('permissions')->where('code', 'admin.employee.show')->value('id');
                $roles  = $showId ? DB::table('permission_role')->where('permission_id', $showId)->pluck('role_id')->all() : [];
                $roles  = array_values(array_unique(array_merge([\App\Lib\PermissionPolicy::SUPER_ROLE], $roles)));
            } else {
                $roles = \App\Lib\PermissionPolicy::rolesFor($code);
            }

            foreach ($roles as $roleId) {
                DB::table('permission_role')->updateOrInsert(['permission_id' => $id, 'role_id' => $roleId]);
            }
        }

        Cache::flush();
    }

    public function down(): void
    {
        if (Schema::hasTable('permissions')) {
            $ids = DB::table('permissions')->whereIn('code', ['admin.cache.clear', 'admin.employee.attachment'])->pluck('id');
            DB::table('permission_role')->whereIn('permission_id', $ids)->delete();
            DB::table('permissions')->whereIn('id', $ids)->delete();
            Cache::flush();
        }

        if (Schema::hasTable('histories')) {
            Schema::table('histories', function (Blueprint $table) {
                foreach (['status', 'attachment', 'sent_count', 'failed_count'] as $c) {
                    if (Schema::hasColumn('histories', $c)) {
                        $table->dropColumn($c);
                    }
                }
            });
        }
    }
};
