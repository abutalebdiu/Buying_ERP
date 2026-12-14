<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B6: ফ্যাক্টরি সক্ষমতা ও মূল্যায়ন
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('factory_evaluations', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('factory_id')->nullable();
            $t->date('evaluated_on')->nullable();
            $t->string('type', 30)->nullable();
            $t->decimal('score', 7, 4)->default(0);
            $t->string('grade', 30)->nullable();
            $t->integer('capacity_pcs_month')->nullable();
            $t->integer('lines')->nullable();
            $t->date('valid_until')->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('factory_id', 'factory_evaluations_factory_id_fk')->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('factory_evaluations');
    }
};
