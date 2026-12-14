<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B4: বায়ার ভিজিট (D10; পুরনো buyer_* টেবিলের বদলে)
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('buyer_visits', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30); $t->unique('code', 'buyer_visits_code_unique');
            $t->unsignedBigInteger('buyer_id')->nullable();
            $t->string('purpose', 191)->nullable();
            $t->date('arrive_on')->nullable();
            $t->date('leave_on')->nullable();
            $t->unsignedBigInteger('host_id')->nullable();
            $t->boolean('recoverable')->default(false);
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('buyer_id', 'buyer_visits_buyer_id_fk')->references('id')->on('users')->restrictOnDelete();
            $t->foreign('host_id', 'buyer_visits_host_id_fk')->references('id')->on('employees')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('buyer_visits');
    }
};
