<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B2: ছুটিতে থাকলে অনুমোদন অন্যকে
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('approval_delegations', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('from_admin_id')->nullable();
            $t->unsignedBigInteger('to_admin_id')->nullable();
            $t->string('doc_type', 30)->nullable();
            $t->date('starts_on')->nullable();
            $t->date('ends_on')->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('from_admin_id', 'approval_delegations_from_admin_id_fk')->references('id')->on('admins')->restrictOnDelete();
            $t->foreign('to_admin_id', 'approval_delegations_to_admin_id_fk')->references('id')->on('admins')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_delegations');
    }
};
