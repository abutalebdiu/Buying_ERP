<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B2: মেয়াদ/সময়সীমার সতর্কতা (LC, EXP, সার্টিফিকেট)
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reminders', function (Blueprint $t) {
            $t->id();
            $t->string('remindable_type', 191)->nullable();
            $t->unsignedBigInteger('remindable_id')->nullable();
            $t->dateTime('remind_at')->nullable();
            $t->string('channel', 30)->nullable();
            $t->unsignedBigInteger('admin_id')->nullable();
            $t->dateTime('sent_at')->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('admin_id', 'reminders_admin_id_fk')->references('id')->on('admins')->restrictOnDelete();
            $t->index('remind_at', 'reminders_remind_at_idx');
            $t->index(['remindable_type', 'remindable_id'], 'reminders_remindable_type_remindable_id_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reminders');
    }
};
