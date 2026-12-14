<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B2: ওয়ার্কফ্লোর ধাপ; নিজের কাজ নিজে অনুমোদন বন্ধ
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('approval_steps', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('approval_workflow_id');
            $t->integer('step_no')->nullable();
            $t->unsignedBigInteger('role_id')->nullable();
            $t->unsignedBigInteger('admin_id')->nullable();
            $t->boolean('allow_self')->default(false);
            $t->timestamps();
            $t->foreign('approval_workflow_id', 'approval_steps_approval_workflow_id_fk')->references('id')->on('approval_workflows')->cascadeOnDelete();
            $t->foreign('role_id', 'approval_steps_role_id_fk')->references('id')->on('roles')->restrictOnDelete();
            $t->foreign('admin_id', 'approval_steps_admin_id_fk')->references('id')->on('admins')->restrictOnDelete();
            $t->unique(['approval_workflow_id', 'step_no'], 'approval_steps_approval_workflow_id_step_no_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_steps');
    }
};
