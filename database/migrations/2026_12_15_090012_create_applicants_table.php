<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B9: আবেদনকারী
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('applicants', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('job_post_id')->nullable();
            $t->string('name', 191)->nullable();
            $t->string('email', 191)->nullable();
            $t->string('phone', 191)->nullable();
            $t->string('cv_path', 191)->nullable();
            $t->string('stage', 30)->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('job_post_id', 'applicants_job_post_id_fk')->references('id')->on('job_posts')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('applicants');
    }
};
