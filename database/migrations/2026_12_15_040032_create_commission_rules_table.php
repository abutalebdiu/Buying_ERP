<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B4: স্তরভিত্তিক হার: বায়ার, চুক্তি, ক্যাটাগরি, স্টাইল
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commission_rules', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('commission_agreement_id');
            $t->string('scope', 30)->nullable();
            $t->unsignedBigInteger('scope_id')->nullable();
            $t->string('basis', 30)->nullable();
            $t->decimal('rate', 18, 6)->default(0);
            $t->decimal('min_qty', 18, 3)->default(0);
            $t->integer('priority')->nullable();
            $t->timestamps();
            $t->foreign('commission_agreement_id', 'commission_rules_commission_agreement_id_fk')->references('id')->on('commission_agreements')->cascadeOnDelete();
            $t->index(['scope', 'scope_id'], 'commission_rules_scope_scope_id_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commission_rules');
    }
};
