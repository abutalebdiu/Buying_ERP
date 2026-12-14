<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** A date for salary payments, and permission to pay an approved expense claim. */
return new class extends Migration
{
    private array $permissions = [
        'admin.expense.pay'       => ['Expense Pay', 'Expense'],
        'admin.expense.pay.store' => ['Expense Pay Store', 'Expense'],
    ];

    public function up(): void
    {
        if (Schema::hasTable('salary_payment_histories') && !Schema::hasColumn('salary_payment_histories', 'date')) {
            Schema::table('salary_payment_histories', fn (Blueprint $table) => $table->date('date')->nullable()->after('invoice_no'));
        }

        if (!Schema::hasTable('permissions') || !Schema::hasTable('permission_role')) {
            return;
        }

        $roles = DB::table('roles')->pluck('id');

        foreach ($this->permissions as $code => [$name, $group]) {
            $id = DB::table('permissions')->where('code', $code)->value('id')
                ?: DB::table('permissions')->insertGetId(['name' => $name, 'group' => $group, 'code' => $code]);

            foreach ($roles as $roleId) {
                DB::table('permission_role')->updateOrInsert(['permission_id' => $id, 'role_id' => $roleId]);
            }
        }

        Cache::flush();
    }

    public function down(): void
    {
        if (Schema::hasColumn('salary_payment_histories', 'date')) {
            Schema::table('salary_payment_histories', fn (Blueprint $table) => $table->dropColumn('date'));
        }

        if (Schema::hasTable('permissions')) {
            $ids = DB::table('permissions')->whereIn('code', array_keys($this->permissions))->pluck('id');
            DB::table('permission_role')->whereIn('permission_id', $ids)->delete();
            DB::table('permissions')->whereIn('id', $ids)->delete();
        }
    }
};
