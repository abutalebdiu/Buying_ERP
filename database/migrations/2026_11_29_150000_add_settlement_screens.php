<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * What the customer and supplier settlement screens need: a business date, two
 * ledger module types of their own, and permission rows for the new routes.
 */
return new class extends Migration
{
    private array $moduleTypes = [
        34 => ['name' => 'Customer Settlement', 'short_code' => 'CSTM'],
        35 => ['name' => 'Supplier Settlement', 'short_code' => 'SSTM'],
    ];

    private array $actions = ['index', 'create', 'store', 'edit', 'update', 'destroy'];

    public function up(): void
    {
        if (Schema::hasTable('settlements') && !Schema::hasColumn('settlements', 'date')) {
            Schema::table('settlements', fn (Blueprint $table) => $table->date('date')->nullable()->after('tnx_no'));
            DB::table('settlements')->whereNull('date')->update(['date' => DB::raw('DATE(created_at)')]);
        }

        $this->addModuleTypes();
        $this->grantPermissions();
    }

    private function addModuleTypes(): void
    {
        if (!Schema::hasTable('module_types')) {
            return;
        }

        $columns = Schema::getColumnListing('module_types');

        foreach ($this->moduleTypes as $id => $type) {
            if (DB::table('module_types')->where('id', $id)->exists()) {
                continue;
            }

            $row = ['id' => $id] + array_intersect_key($type, array_flip($columns));

            if (in_array('status', $columns, true))     $row['status'] = 'Active';
            if (in_array('entry_id', $columns, true))   $row['entry_id'] = 1;
            if (in_array('created_at', $columns, true)) { $row['created_at'] = now(); $row['updated_at'] = now(); }

            DB::table('module_types')->insert($row);
        }
    }

    /** Without a permission row a new route is denied to everyone but admin 1. */
    private function grantPermissions(): void
    {
        if (!Schema::hasTable('permissions') || !Schema::hasTable('permission_role')) {
            return;
        }

        $roles = DB::table('roles')->pluck('id');

        foreach (['customersettlement', 'suppliersettlement'] as $resource) {
            foreach ($this->actions as $action) {
                $code = "admin.{$resource}.{$action}";

                $id = DB::table('permissions')->where('code', $code)->value('id')
                    ?: DB::table('permissions')->insertGetId([
                        'name'  => ucfirst($resource) . ' ' . ucfirst($action),
                        'group' => ucfirst($resource),
                        'code'  => $code,
                    ]);

                foreach ($roles as $roleId) {
                    DB::table('permission_role')->updateOrInsert(['permission_id' => $id, 'role_id' => $roleId]);
                }
            }
        }

        // The route this replaces is gone.
        $old = DB::table('permissions')->where('code', 'admin.supplier.payable.payment')->pluck('id');
        DB::table('permission_role')->whereIn('permission_id', $old)->delete();
        DB::table('permissions')->whereIn('id', $old)->delete();

        Cache::flush();
    }

    public function down(): void
    {
        if (Schema::hasColumn('settlements', 'date')) {
            Schema::table('settlements', fn (Blueprint $table) => $table->dropColumn('date'));
        }

        if (Schema::hasTable('module_types')) {
            DB::table('module_types')->whereIn('id', array_keys($this->moduleTypes))->delete();
        }

        if (Schema::hasTable('permissions') && Schema::hasTable('permission_role')) {
            $ids = DB::table('permissions')
                ->where(fn ($q) => $q->where('code', 'like', 'admin.customersettlement.%')->orWhere('code', 'like', 'admin.suppliersettlement.%'))
                ->pluck('id');
            DB::table('permission_role')->whereIn('permission_id', $ids)->delete();
            DB::table('permissions')->whereIn('id', $ids)->delete();
        }
    }
};
