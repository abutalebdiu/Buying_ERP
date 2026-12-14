<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B2: LC এট সাইট/ইউজান্স, TT আগে/পরে, DP, DA, CAD
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_terms', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30); $t->unique('code', 'payment_terms_code_unique');
            $t->string('name', 191)->nullable();
            $t->string('type', 30)->nullable();
            $t->integer('days')->nullable();
            $t->decimal('advance_pct', 7, 4)->default(0);
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_terms');
    }
};
