<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B2: কোন সেটিং কে কখন বদলাল
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('setting_logs', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('setting_id');
            $t->text('old_value')->nullable();
            $t->text('new_value')->nullable();
            $t->unsignedBigInteger('changed_by')->nullable();
            $t->timestamps();
            $t->foreign('setting_id', 'setting_logs_setting_id_fk')->references('id')->on('settings')->cascadeOnDelete();
            $t->foreign('changed_by', 'setting_logs_changed_by_fk')->references('id')->on('admins')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('setting_logs');
    }
};
