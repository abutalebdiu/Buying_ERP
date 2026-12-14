<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B4: ভিজিটে কারা এলেন
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('buyer_visit_members', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('buyer_visit_id');
            $t->string('name', 191)->nullable();
            $t->string('designation', 191)->nullable();
            $t->timestamps();
            $t->foreign('buyer_visit_id', 'buyer_visit_members_buyer_visit_id_fk')->references('id')->on('buyer_visits')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('buyer_visit_members');
    }
};
