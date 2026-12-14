<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B4: প্রোটো, ফিট, PP, সাইজ সেট, শিপমেন্ট
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sample_types', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30); $t->unique('code', 'sample_types_code_unique');
            $t->string('name', 191)->nullable();
            $t->integer('sort')->nullable();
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
        Schema::dropIfExists('sample_types');
    }
};
