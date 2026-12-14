<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B6: ল্যাব টেস্ট
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lab_tests', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('order_id')->nullable();
            $t->unsignedBigInteger('style_id')->nullable();
            $t->unsignedBigInteger('lab_id')->nullable();
            $t->string('test_type', 30)->nullable();
            $t->date('sent_on')->nullable();
            $t->date('result_on')->nullable();
            $t->string('result', 30)->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('order_id', 'lab_tests_order_id_fk')->references('id')->on('orders')->restrictOnDelete();
            $t->foreign('style_id', 'lab_tests_style_id_fk')->references('id')->on('styles')->restrictOnDelete();
            $t->foreign('lab_id', 'lab_tests_lab_id_fk')->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lab_tests');
    }
};
