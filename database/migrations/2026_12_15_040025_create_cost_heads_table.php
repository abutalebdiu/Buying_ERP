<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B4: খরচের খাত: কাপড়, ট্রিমস, CM, ওয়াশ, টেস্ট, ভাড়া
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cost_heads', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30); $t->unique('code', 'cost_heads_code_unique');
            $t->string('name', 191)->nullable();
            $t->string('name_bn', 191)->nullable();
            $t->string('group', 30)->nullable();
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
        Schema::dropIfExists('cost_heads');
    }
};
