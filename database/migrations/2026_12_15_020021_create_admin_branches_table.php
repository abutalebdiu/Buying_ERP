<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B2: কোন ব্যবহারকারী কোন ব্রাঞ্চ দেখবে
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_branches', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('admin_id')->nullable();
            $t->unsignedBigInteger('branch_id')->nullable();
            $t->boolean('is_default')->default(false);
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('admin_id', 'admin_branches_admin_id_fk')->references('id')->on('admins')->restrictOnDelete();
            $t->foreign('branch_id', 'admin_branches_branch_id_fk')->references('id')->on('branches')->restrictOnDelete();
            $t->unique(['admin_id', 'branch_id'], 'admin_branches_admin_id_branch_id_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_branches');
    }
};
