<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B3: admins: employee link, default branch, language
// Only adds columns and foreign keys; no existing column is removed or renamed.
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admins', function (Blueprint $t) {
            $t->unsignedBigInteger('employee_id')->nullable();
            $t->unsignedBigInteger('default_branch_id')->nullable();
            $t->string('locale', 5)->default('bn');
            $t->dateTime('last_login_at')->nullable();
            $t->foreign('role_id', 'admins_role_id_fk')->references('id')->on('roles')->restrictOnDelete();
            $t->foreign('employee_id', 'admins_employee_id_fk')->references('id')->on('employees')->restrictOnDelete();
            $t->foreign('default_branch_id', 'admins_default_branch_id_fk')->references('id')->on('branches')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('admins', function (Blueprint $t) {
            $t->dropForeign('admins_role_id_fk');
            $t->dropForeign('admins_employee_id_fk');
            $t->dropForeign('admins_default_branch_id_fk');
        });
        if (Schema::hasIndex('admins', 'admins_role_id_fk')) {
            Schema::table('admins', fn (Blueprint $t) => $t->dropIndex('admins_role_id_fk'));
        }
        Schema::table('admins', function (Blueprint $t) {
            $t->dropColumn(['employee_id', 'default_branch_id', 'locale', 'last_login_at']);
        });
    }
};
