<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B7: অনুমতিপত্র (UD, UP ইত্যাদি)
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permits', function (Blueprint $t) {
            $t->id();
            $t->string('permit_type', 30)->nullable();
            $t->string('number', 191)->nullable();
            $t->string('related_type', 191)->nullable();
            $t->unsignedBigInteger('related_id')->nullable();
            $t->date('issued_on')->nullable();
            $t->date('expires_on')->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->index('expires_on', 'permits_expires_on_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permits');
    }
};
