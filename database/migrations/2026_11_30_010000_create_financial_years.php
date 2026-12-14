<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Step 2 of docs/accounting-plan.md — financial years.
 *
 * A period that can be reported on and closed. Closing it locks posting: no
 * payment, expense, salary or journal entry may be dated inside a closed year.
 *
 * The existing `years` table is left alone — it is a label list the payroll
 * screens use, not an accounting period.
 */
return new class extends Migration
{
    private array $permissions = [
        'admin.financialyear.index'   => 'Financial Year List',
        'admin.financialyear.store'   => 'Financial Year Store',
        'admin.financialyear.update'  => 'Financial Year Update',
        'admin.financialyear.destroy' => 'Financial Year Destroy',
        'admin.financialyear.close'   => 'Financial Year Close',
        'admin.financialyear.reopen'  => 'Financial Year Reopen',
    ];

    public function up(): void
    {
        if (!Schema::hasTable('financial_years')) {
            Schema::create('financial_years', function (Blueprint $table) {
                $table->id();
                $table->string('name', 60)->unique();
                $table->date('start_date');
                $table->date('end_date');
                // Closed means nothing may be posted into it.
                $table->enum('status', ['Open', 'Closed'])->default('Open');
                $table->timestamp('closed_at')->nullable();
                $table->unsignedBigInteger('closed_by')->nullable();
                $table->string('note', 500)->nullable();
                $table->unsignedBigInteger('entry_id')->nullable();
                $table->unsignedBigInteger('edit_id')->nullable();
                $table->timestamp('edit_at')->nullable();
                $table->timestamps();

                $table->index(['start_date', 'end_date']);
            });
        }

        // The books open 1 January 2026 and the year runs January to December.
        if (!DB::table('financial_years')->exists()) {
            DB::table('financial_years')->insert([
                'name'       => 'FY 2026',
                'start_date' => '2026-01-01',
                'end_date'   => '2026-12-31',
                'status'     => 'Open',
                'note'       => 'The first year of the books.',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if (!Schema::hasTable('permissions') || !Schema::hasTable('permission_role')) {
            return;
        }

        $roles = DB::table('roles')->pluck('id');

        foreach ($this->permissions as $code => $name) {
            $id = DB::table('permissions')->where('code', $code)->value('id')
                ?: DB::table('permissions')->insertGetId(['name' => $name, 'group' => 'Financial Year', 'code' => $code]);

            foreach ($roles as $roleId) {
                DB::table('permission_role')->updateOrInsert(['permission_id' => $id, 'role_id' => $roleId]);
            }
        }

        Cache::flush();
    }

    public function down(): void
    {
        if (Schema::hasTable('permissions')) {
            $ids = DB::table('permissions')->whereIn('code', array_keys($this->permissions))->pluck('id');
            DB::table('permission_role')->whereIn('permission_id', $ids)->delete();
            DB::table('permissions')->whereIn('id', $ids)->delete();
        }

        Schema::dropIfExists('financial_years');
    }
};
