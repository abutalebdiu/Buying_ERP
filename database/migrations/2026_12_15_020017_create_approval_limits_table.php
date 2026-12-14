<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B2: রোল/ব্যক্তির টাকার সীমা
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('approval_limits', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('role_id')->nullable();
            $t->unsignedBigInteger('admin_id')->nullable();
            $t->string('doc_type', 30)->nullable();
            $t->decimal('max_amount', 20, 2)->default(0);
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('role_id', 'approval_limits_role_id_fk')->references('id')->on('roles')->restrictOnDelete();
            $t->foreign('admin_id', 'approval_limits_admin_id_fk')->references('id')->on('admins')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_limits');
    }
};
