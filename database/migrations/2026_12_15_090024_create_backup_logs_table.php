<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B9: ব্যাকআপ চলেছে কি না
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('backup_logs', function (Blueprint $t) {
            $t->id();
            $t->string('backup_type', 30)->nullable();
            $t->string('file', 191)->nullable();
            $t->integer('size_mb')->nullable();
            $t->boolean('offsite_ok')->default(false);
            $t->dateTime('started_at')->nullable();
            $t->dateTime('finished_at')->nullable();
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
        Schema::dropIfExists('backup_logs');
    }
};
