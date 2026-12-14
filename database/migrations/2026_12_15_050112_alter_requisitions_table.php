<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B5: requisitions: branch and cost centre
// Only adds columns and foreign keys; no existing column is removed or renamed.
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('requisitions', function (Blueprint $t) {
            $t->unsignedBigInteger('branch_id')->nullable();
            $t->unsignedBigInteger('cost_center_id')->nullable();
            $t->foreign('employee_id', 'requisitions_employee_id_fk')->references('id')->on('employees')->restrictOnDelete();
            $t->foreign('branch_id', 'requisitions_branch_id_fk')->references('id')->on('branches')->restrictOnDelete();
            $t->foreign('cost_center_id', 'requisitions_cost_center_id_fk')->references('id')->on('cost_centers')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('requisitions', function (Blueprint $t) {
            $t->dropForeign('requisitions_employee_id_fk');
            $t->dropForeign('requisitions_branch_id_fk');
            $t->dropForeign('requisitions_cost_center_id_fk');
        });
        if (Schema::hasIndex('requisitions', 'requisitions_employee_id_fk')) {
            Schema::table('requisitions', fn (Blueprint $t) => $t->dropIndex('requisitions_employee_id_fk'));
        }
        Schema::table('requisitions', function (Blueprint $t) {
            $t->dropColumn(['branch_id', 'cost_center_id']);
        });
    }
};
