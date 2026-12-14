<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B9: নিয়োগ বিজ্ঞপ্তি
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_posts', function (Blueprint $t) {
            $t->id();
            $t->string('title', 191)->nullable();
            $t->unsignedBigInteger('department_id')->nullable();
            $t->unsignedBigInteger('designation_id')->nullable();
            $t->integer('vacancies')->nullable();
            $t->date('closes_on')->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('department_id', 'job_posts_department_id_fk')->references('id')->on('departments')->restrictOnDelete();
            $t->foreign('designation_id', 'job_posts_designation_id_fk')->references('id')->on('designations')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_posts');
    }
};
