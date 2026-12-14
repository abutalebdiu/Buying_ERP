<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B2: খরচের কেন্দ্র: বিভাগ, প্রজেক্ট
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cost_centers', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30); $t->unique('code', 'cost_centers_code_unique');
            $t->string('name', 191)->nullable();
            $t->string('name_bn', 191)->nullable();
            $t->unsignedBigInteger('branch_id')->nullable();
            $t->unsignedBigInteger('parent_id')->nullable();
            $t->unsignedBigInteger('department_id')->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('branch_id', 'cost_centers_branch_id_fk')->references('id')->on('branches')->restrictOnDelete();
            $t->foreign('parent_id', 'cost_centers_parent_id_fk')->references('id')->on('cost_centers')->restrictOnDelete();
            $t->foreign('department_id', 'cost_centers_department_id_fk')->references('id')->on('departments')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cost_centers');
    }
};
