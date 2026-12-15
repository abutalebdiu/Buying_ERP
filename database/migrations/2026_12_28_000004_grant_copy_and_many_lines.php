<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Copy a cost sheet, and add many cost lines / defects at once, do what the one-row screens do, so the roles
 * that may add those get them too. (permission:sync adds new routes, but grants none.)
 */
return new class extends Migration
{
    private const GRANTS = [
        'admin.costsheet.create' => ['admin.costsheet.copy' => ['Costsheet Copy', 'Costsheet']],
        'admin.costsheetitem.create' => ['admin.costsheet.addlines' => ['Costsheet Addlines', 'Costsheet'], 'admin.costsheet.savelines' => ['Costsheet Savelines', 'Costsheet']],
        'admin.inspectiondefect.create' => ['admin.inspection.adddefects' => ['Inspection Adddefects', 'Inspection'], 'admin.inspection.savedefects' => ['Inspection Savedefects', 'Inspection']],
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
