<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B3: employees: designation, branch, cost centre, login link
// Only adds columns and foreign keys; no existing column is removed or renamed.
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $t) {
            $t->unsignedBigInteger('designation_id')->nullable();
            $t->unsignedBigInteger('branch_id')->nullable();
            $t->unsignedBigInteger('cost_center_id')->nullable();
            $t->unsignedBigInteger('admin_id')->nullable();
            $t->foreign('department_id', 'employees_department_id_fk')->references('id')->on('departments')->restrictOnDelete();
            $t->foreign('designation_id', 'employees_designation_id_fk')->references('id')->on('designations')->restrictOnDelete();
            $t->foreign('branch_id', 'employees_branch_id_fk')->references('id')->on('branches')->restrictOnDelete();
            $t->foreign('cost_center_id', 'employees_cost_center_id_fk')->references('id')->on('cost_centers')->restrictOnDelete();
            $t->foreign('admin_id', 'employees_admin_id_fk')->references('id')->on('admins')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $t) {
            $t->dropForeign('employees_department_id_fk');
            $t->dropForeign('employees_designation_id_fk');
            $t->dropForeign('employees_branch_id_fk');
            $t->dropForeign('employees_cost_center_id_fk');
            $t->dropForeign('employees_admin_id_fk');
        });
        if (Schema::hasIndex('employees', 'employees_department_id_fk')) {
            Schema::table('employees', fn (Blueprint $t) => $t->dropIndex('employees_department_id_fk'));
        }
        Schema::table('employees', function (Blueprint $t) {
            $t->dropColumn(['designation_id', 'branch_id', 'cost_center_id', 'admin_id']);
        });
    }
};
