<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A requisition is goods taken out in the morning; in the evening the unsold
 * remainder comes back. NULL sold/returned means the return is not recorded yet.
 */
return new class extends Migration
{
    private array $permissions = [
        'admin.requisition.pending'     => 'Requisition Pending Return',
        'admin.requisition.report'      => 'Requisition Sale Report',
        'admin.requisition.return'      => 'Requisition Return',
        'admin.requisition.return.save' => 'Requisition Return Save',
        'admin.requisition.reopen'      => 'Requisition Reopen',
    ];

    public function up(): void
    {
        $this->column('requisition_details', 'sold_qty', fn (Blueprint $t) => $t->double('sold_qty')->nullable());
        $this->column('requisition_details', 'returned_qty', fn (Blueprint $t) => $t->double('returned_qty')->nullable());
        $this->column('requisitions', 'closed_at', fn (Blueprint $t) => $t->timestamp('closed_at')->nullable()->index());
        $this->column('requisitions', 'closed_id', fn (Blueprint $t) => $t->unsignedInteger('closed_id')->nullable());
        $this->column('requisitions', 'return_note', fn (Blueprint $t) => $t->text('return_note')->nullable());

        // Without a permission row a new route is denied to everyone but admin 1.
        if (Schema::hasTable('permissions') && Schema::hasTable('permission_role')) {
            $roles = DB::table('roles')->pluck('id');

            foreach ($this->permissions as $code => $name) {
                $id = DB::table('permissions')->where('code', $code)->value('id')
                    ?: DB::table('permissions')->insertGetId(['name' => $name, 'group' => 'Requisition', 'code' => $code]);

                foreach ($roles as $roleId) {
                    DB::table('permission_role')->updateOrInsert(['permission_id' => $id, 'role_id' => $roleId]);
                }
            }

            Cache::flush();
        }
    }

    private function column(string $table, string $column, Closure $add): void
    {
        if (Schema::hasTable($table) && !Schema::hasColumn($table, $column)) {
            Schema::table($table, $add);
        }
    }

    public function down(): void
    {
        foreach (['requisition_details' => ['sold_qty', 'returned_qty'], 'requisitions' => ['closed_at', 'closed_id', 'return_note']] as $table => $columns) {
            foreach ($columns as $column) {
                if (Schema::hasColumn($table, $column)) {
                    Schema::table($table, fn (Blueprint $t) => $t->dropColumn($column));
                }
            }
        }

        if (Schema::hasTable('permissions') && Schema::hasTable('permission_role')) {
            $ids = DB::table('permissions')->whereIn('code', array_keys($this->permissions))->pluck('id');
            DB::table('permission_role')->whereIn('permission_id', $ids)->delete();
            DB::table('permissions')->whereIn('id', $ids)->delete();
        }
    }
};
