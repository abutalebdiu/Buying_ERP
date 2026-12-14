<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Page views, searches and crawler visits of the public website. No IP address is stored. */
return new class extends Migration
{
    private array $permissions = [
        'admin.websiteanalytics.index' => 'Visitor Analytics',
    ];

    public function up(): void
    {
        if (!Schema::hasTable('web_visits')) {
            Schema::create('web_visits', function (Blueprint $table) {
                $table->id();
                $table->date('visit_date');
                // One person on one day. It cannot be traced back, or followed to the next day.
                $table->char('visitor', 64);
                $table->string('path', 255);
                $table->string('route', 60);
                $table->unsignedBigInteger('item_id')->nullable();
                $table->string('source', 80)->default('Direct');
                $table->string('device', 10)->default('Desktop');
                $table->timestamp('created_at')->nullable();
                $table->index(['visit_date', 'source']);
                $table->index(['visit_date', 'route', 'item_id']);
            });
        }

        if (!Schema::hasTable('web_searches')) {
            Schema::create('web_searches', function (Blueprint $table) {
                $table->id();
                $table->date('search_date');
                $table->char('visitor', 64);
                $table->string('term', 80);
                $table->unsignedInteger('results')->default(0);
                $table->timestamp('created_at')->nullable();
                $table->index(['search_date', 'term']);
            });
        }

        if (!Schema::hasTable('web_bot_hits')) {
            Schema::create('web_bot_hits', function (Blueprint $table) {
                $table->id();
                $table->date('hit_date');
                $table->string('bot', 60);
                $table->string('kind', 10);
                $table->string('path', 255);
                $table->unsignedSmallInteger('status')->default(200);
                $table->timestamp('created_at')->nullable();
                $table->index(['hit_date', 'kind', 'bot']);
            });
        }

        if (Schema::hasTable('permissions') && Schema::hasTable('permission_role')) {
            foreach ($this->permissions as $code => $name) {
                $id = DB::table('permissions')->where('code', $code)->value('id')
                    ?: DB::table('permissions')->insertGetId(['name' => $name, 'group' => 'Visitor Analytics', 'code' => $code]);

                foreach (\App\Lib\PermissionPolicy::rolesFor($code) as $roleId) {
                    DB::table('permission_role')->updateOrInsert(['permission_id' => $id, 'role_id' => $roleId]);
                }
            }
        }

        Cache::flush();
    }

    public function down(): void
    {
        Schema::dropIfExists('web_bot_hits');
        Schema::dropIfExists('web_searches');
        Schema::dropIfExists('web_visits');

        if (Schema::hasTable('permissions')) {
            $ids = DB::table('permissions')->whereIn('code', array_keys($this->permissions))->pluck('id');
            DB::table('permission_role')->whereIn('permission_id', $ids)->delete();
            DB::table('permissions')->whereIn('id', $ids)->delete();
        }

        Cache::flush();
    }
};
