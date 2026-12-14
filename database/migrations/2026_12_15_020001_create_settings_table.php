<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B2: সব ডাইনামিক সেটিং (D14): কী-মান জোড়া, গ্রুপ ধরে
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $t) {
            $t->id();
            $t->string('key', 191); $t->unique('key', 'settings_key_unique');
            $t->string('group', 30)->nullable();
            $t->text('value')->nullable();
            $t->string('type', 30)->nullable();
            $t->boolean('is_public')->default(false);
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->index('group', 'settings_group_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
