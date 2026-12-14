<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B2: প্রতিটা অনুমোদন/ফেরত/বাতিলের লগ
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('approval_logs', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('approval_request_id');
            $t->integer('step_no')->nullable();
            $t->string('action', 30)->nullable();
            $t->unsignedBigInteger('acted_by')->nullable();
            $t->text('comment')->nullable();
            $t->timestamps();
            $t->foreign('approval_request_id', 'approval_logs_approval_request_id_fk')->references('id')->on('approval_requests')->cascadeOnDelete();
            $t->foreign('acted_by', 'approval_logs_acted_by_fk')->references('id')->on('admins')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_logs');
    }
};
