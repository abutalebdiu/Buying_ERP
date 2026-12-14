<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Page wording, share image and tracking codes for the public website. */
return new class extends Migration
{
    private array $permissions = [
        'admin.websiteseo.index'  => 'SEO & Tracking',
        'admin.websiteseo.update' => 'Update SEO & Tracking',
    ];

    public function up(): void
    {
        if (Schema::hasTable('general_settings') && !Schema::hasColumn('general_settings', 'web_seo')) {
            Schema::table('general_settings', fn (Blueprint $table) => $table->longText('web_seo')->nullable());
        }

        if (Schema::hasTable('permissions') && Schema::hasTable('permission_role')) {
            foreach ($this->permissions as $code => $name) {
                $id = DB::table('permissions')->where('code', $code)->value('id')
                    ?: DB::table('permissions')->insertGetId(['name' => $name, 'group' => 'SEO & Tracking', 'code' => $code]);

                foreach (\App\Lib\PermissionPolicy::rolesFor($code) as $roleId) {
                    DB::table('permission_role')->updateOrInsert(['permission_id' => $id, 'role_id' => $roleId]);
                }
            }
        }

        Cache::flush();
    }

    public function down(): void
    {
        if (Schema::hasColumn('general_settings', 'web_seo')) {
            Schema::table('general_settings', fn (Blueprint $table) => $table->dropColumn('web_seo'));
        }

        if (Schema::hasTable('permissions')) {
            $ids = DB::table('permissions')->whereIn('code', array_keys($this->permissions))->pluck('id');
            DB::table('permission_role')->whereIn('permission_id', $ids)->delete();
            DB::table('permissions')->whereIn('id', $ids)->delete();
        }

        Cache::flush();
    }
};
