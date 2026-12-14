<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Requests an employee raises from the portal: conveyance, leave, attendance, advance, loan. */
return new class extends Migration
{
    private array $permissions = [
        'admin.employeerequest.index'   => 'Employee Request List',
        'admin.employeerequest.show'    => 'Employee Request Review',
        'admin.employeerequest.approve' => 'Employee Request Approve',
        'admin.employeerequest.reject'  => 'Employee Request Reject',
        'admin.attendance.destroy'      => 'Attendance Destroy',
    ];

    public function up(): void
    {
        $add = function (string $table, string $column, \Closure $define) {
            if (Schema::hasTable($table) && !Schema::hasColumn($table, $column)) {
                Schema::table($table, fn (Blueprint $t) => $define($t));
            }
        };

        $add('conveyance_allowances', 'approval_status', fn ($t) => $t->enum('approval_status', ['Pending', 'Approved', 'Rejected'])->default('Approved'));
        $add('conveyance_allowances', 'approved_id', fn ($t) => $t->unsignedBigInteger('approved_id')->nullable());
        $add('conveyance_allowances', 'approved_at', fn ($t) => $t->timestamp('approved_at')->nullable());
        $add('conveyance_allowances', 'from_place', fn ($t) => $t->string('from_place')->nullable());
        $add('conveyance_allowances', 'to_place', fn ($t) => $t->string('to_place')->nullable());
        $add('conveyance_allowances', 'transport', fn ($t) => $t->string('transport', 60)->nullable());
        $add('conveyance_allowances', 'claimed_amount', fn ($t) => $t->decimal('claimed_amount', 15, 2)->nullable());

        $add('attendance_applications', 'reason', fn ($t) => $t->text('reason')->nullable());

        foreach (['conveyance_allowances', 'attendance_applications', 'salary_advances', 'loans'] as $table) {
            $add($table, 'admin_note', fn ($t) => $t->string('admin_note', 500)->nullable());
        }

        $add('salary_advances', 'approved_id', fn ($t) => $t->unsignedBigInteger('approved_id')->nullable());
        $add('salary_advances', 'approved_at', fn ($t) => $t->timestamp('approved_at')->nullable());
        $add('attendances', 'source', fn ($t) => $t->string('source', 20)->nullable());
        $add('attendances', 'note', fn ($t) => $t->string('note', 500)->nullable());

        if (!Schema::hasTable('attendance_requests')) {
            Schema::create('attendance_requests', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('employee_id')->index();
                $t->date('date');
                $t->time('in_time')->nullable();
                $t->time('out_time')->nullable();
                $t->string('reason', 500);
                $t->enum('status', ['Pending', 'Approved', 'Rejected'])->default('Pending')->index();
                $t->string('admin_note', 500)->nullable();
                $t->unsignedBigInteger('approved_id')->nullable();
                $t->timestamp('approved_at')->nullable();
                $t->timestamps();
            });
        }

        if (!Schema::hasTable('permissions') || !Schema::hasTable('permission_role')) {
            return;
        }

        $roles = DB::table('roles')->pluck('id');

        foreach ($this->permissions as $code => $name) {
            $id = DB::table('permissions')->where('code', $code)->value('id')
                ?: DB::table('permissions')->insertGetId(['name' => $name, 'group' => 'Employee Requests', 'code' => $code]);

            foreach ($roles as $roleId) {
                DB::table('permission_role')->updateOrInsert(['permission_id' => $id, 'role_id' => $roleId]);
            }
        }

        Cache::flush();
    }

    public function down(): void
    {
        // The columns hold request history; they are left in place.
    }
};
