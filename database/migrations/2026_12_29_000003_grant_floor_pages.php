<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The phone pages on the factory floor do what the full QC and production screens do, so the roles
 * that may use those get them too. (permission:sync adds new routes, but grants none.)
 */
return new class extends Migration
{
    private const GRANTS = [
        'admin.inspection.index' => ['admin.floor.index' => ['Floor Index', 'Floor']],
        'admin.inspectiondefect.create' => ['admin.floor.inspection' => ['Floor Inspection', 'Floor'], 'admin.floor.tap' => ['Floor Tap', 'Floor']],
        'admin.productionupdate.create' => ['admin.floor.production' => ['Floor Production', 'Floor'], 'admin.floor.saveproduction' => ['Floor Saveproduction', 'Floor']],
    ];

    public function up(): void
    {
        foreach (self::GRANTS as $from => $new) {
            $source = DB::table('permissions')->where('code', $from)->value('id');
            $roles = $source ? DB::table('permission_role')->where('permission_id', $source)->pluck('role_id')->unique() : collect();
            foreach ($new as $code => [$name, $group]) {
                $id = DB::table('permissions')->where('code', $code)->value('id')
                    ?? DB::table('permissions')->insertGetId(['name' => $name, 'group' => $group, 'code' => $code]);
                foreach ($roles as $role) {
                    if (! DB::table('permission_role')->where('permission_id', $id)->where('role_id', $role)->exists()) {
                        DB::table('permission_role')->insert(['permission_id' => $id, 'role_id' => $role]);
                    }
                }
            }
        }
    }

    public function down(): void
    {
        $ids = DB::table('permissions')->whereIn('code', collect(self::GRANTS)->flatMap(fn ($n) => array_keys($n))->all())->pluck('id');
        DB::table('permission_role')->whereIn('permission_id', $ids)->delete();
    }
};
