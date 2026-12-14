<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B2: যেকোনো রেকর্ডে ফাইল (টেক প্যাক, রিপোর্ট, ডকুমেন্ট)
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attachments', function (Blueprint $t) {
            $t->id();
            $t->string('attachable_type', 191)->nullable();
            $t->unsignedBigInteger('attachable_id')->nullable();
            $t->string('category', 30)->nullable();
            $t->string('file_path', 191)->nullable();
            $t->string('file_name', 191)->nullable();
            $t->string('mime', 191)->nullable();
            $t->integer('size_kb')->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->index(['attachable_type', 'attachable_id'], 'attachments_attachable_type_attachable_id_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attachments');
    }
};
