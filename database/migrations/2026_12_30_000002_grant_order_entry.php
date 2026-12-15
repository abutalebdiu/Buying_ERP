<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The Order Board's own order form takes over from the old order form, so whoever could create or edit an
 * order there can do it here; a price offer's revision and outcome go with editing and approving it.
 * (permission:sync adds new routes, but grants none.)
 */
return new class extends Migration
{
    private const GRANTS = [
        'admin.order.create' => ['admin.ordermerch.create' => ['New Order', 'Ordermerch']],
        'admin.order.store' => ['admin.ordermerch.store' => ['Save New Order', 'Ordermerch']],
        'admin.order.edit' => ['admin.ordermerch.editorder' => ['Edit Order', 'Ordermerch']],
        'admin.order.update' => ['admin.ordermerch.updateorder' => ['Save Order Changes', 'Ordermerch']],
        'admin.quotation.edit' => ['admin.quotation.revise' => ['Price Offer Revise', 'Quotation']],
        'admin.quotation.approve' => ['admin.quotation.outcome' => ['Price Offer Outcome', 'Quotation']],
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
