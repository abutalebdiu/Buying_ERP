<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B3: departments: department tree, head, cost centre
// Only adds columns and foreign keys; no existing column is removed or renamed.
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('departments', function (Blueprint $t) {
            $t->unsignedBigInteger('parent_id')->nullable();
            $t->unsignedBigInteger('head_employee_id')->nullable();
            $t->unsignedBigInteger('cost_center_id')->nullable();
            $t->foreign('parent_id', 'departments_parent_id_fk')->references('id')->on('departments')->restrictOnDelete();
            $t->foreign('head_employee_id', 'departments_head_employee_id_fk')->references('id')->on('employees')->restrictOnDelete();
            $t->foreign('cost_center_id', 'departments_cost_center_id_fk')->references('id')->on('cost_centers')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('departments', function (Blueprint $t) {
            $t->dropForeign('departments_parent_id_fk');
            $t->dropForeign('departments_head_employee_id_fk');
            $t->dropForeign('departments_cost_center_id_fk');
        });
        Schema::table('departments', function (Blueprint $t) {
            $t->dropColumn(['parent_id', 'head_employee_id', 'cost_center_id']);
        });
    }
};
