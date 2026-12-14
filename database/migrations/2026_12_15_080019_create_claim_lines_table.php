<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B8: ক্লেইমের লাইন
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('claim_lines', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('buyer_claim_id');
            $t->unsignedBigInteger('order_detail_id')->nullable();
            $t->unsignedBigInteger('defect_code_id')->nullable();
            $t->decimal('qty', 18, 3)->default(0);
            $t->decimal('amount', 20, 4)->default(0);
            $t->timestamps();
            $t->foreign('buyer_claim_id', 'claim_lines_buyer_claim_id_fk')->references('id')->on('buyer_claims')->cascadeOnDelete();
            $t->foreign('order_detail_id', 'claim_lines_order_detail_id_fk')->references('id')->on('order_details')->restrictOnDelete();
            $t->foreign('defect_code_id', 'claim_lines_defect_code_id_fk')->references('id')->on('defect_codes')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('claim_lines');
    }
};
