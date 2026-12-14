<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B6: অর্ডার বদলের ভার্সন ও তুলনা
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_revisions', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('order_id')->nullable();
            $t->integer('revision')->nullable();
            $t->string('reason', 191)->nullable();
            $t->json('before')->nullable();
            $t->json('after')->nullable();
            $t->unsignedBigInteger('approved_by')->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('order_id', 'order_revisions_order_id_fk')->references('id')->on('orders')->restrictOnDelete();
            $t->foreign('approved_by', 'order_revisions_approved_by_fk')->references('id')->on('admins')->restrictOnDelete();
            $t->unique(['order_id', 'revision'], 'order_revisions_order_id_revision_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_revisions');
    }
};
