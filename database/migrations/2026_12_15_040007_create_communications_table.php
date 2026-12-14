<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B4: কল, মিটিং, ইমেইল, ভিজিটের লগ
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('communications', function (Blueprint $t) {
            $t->id();
            $t->string('related_type', 191)->nullable();
            $t->unsignedBigInteger('related_id')->nullable();
            $t->string('type', 30)->nullable();
            $t->string('subject', 191)->nullable();
            $t->text('body')->nullable();
            $t->dateTime('happened_at')->nullable();
            $t->date('next_action_on')->nullable();
            $t->unsignedBigInteger('owner_id')->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('owner_id', 'communications_owner_id_fk')->references('id')->on('employees')->restrictOnDelete();
            $t->index(['related_type', 'related_id'], 'communications_related_type_related_id_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('communications');
    }
};
