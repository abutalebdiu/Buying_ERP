<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The colour x size grid and the many-deliveries form do what the one-row screens do, so every role that
 * may add a size breakdown / a delivery gets them too. (permission:sync adds new routes, but grants none.)
 */
return new class extends Migration
{
    private const GRANTS = [
        'admin.ordersizebreakdown.create' => ['admin.ordermerch.sizegrid' => 'Ordermerch Sizegrid', 'admin.ordermerch.savesizegrid' => 'Ordermerch Savesizegrid'],
        'admin.orderdelivery.create' => ['admin.ordermerch.deliveries' => 'Ordermerch Deliveries', 'admin.ordermerch.savedeliveries' => 'Ordermerch Savedeliveries'],
    ];

    public function up(): void
    {
        foreach (self::GRANTS as $from => $new) {
            $source = DB::table('permissions')->where('code', $from)->value('id');
            $roles = $source ? DB::table('permission_role')->where('permission_id', $source)->pluck('role_id')->unique() : collect();
            foreach ($new as $code => $name) {
                $id = DB::table('permissions')->where('code', $code)->value('id')
                    ?? DB::table('permissions')->insertGetId(['name' => $name, 'group' => 'Ordermerch', 'code' => $code]);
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
