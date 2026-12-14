<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B9: বার্ষিক মূল্যায়ন (ঐচ্ছিক)
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('performance_reviews', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('employee_id')->nullable();
            $t->string('period', 191)->nullable();
            $t->unsignedBigInteger('reviewer_id')->nullable();
            $t->decimal('score', 7, 4)->default(0);
            $t->text('comment')->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('employee_id', 'performance_reviews_employee_id_fk')->references('id')->on('employees')->restrictOnDelete();
            $t->foreign('reviewer_id', 'performance_reviews_reviewer_id_fk')->references('id')->on('employees')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('performance_reviews');
    }
};
