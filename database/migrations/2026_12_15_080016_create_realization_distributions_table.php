<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B8: টাকা ভাগ: ERQ, BTB, PC, মার্জিন, ফ্যাক্টরি, কমিশন, FX
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('realization_distributions', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('realization_id');
            $t->string('head', 30)->nullable();
            $t->unsignedBigInteger('account_id')->nullable();
            $t->unsignedBigInteger('ledger_account_id')->nullable();
            $t->decimal('amount', 20, 4)->default(0);
            $t->decimal('base_amount', 20, 2)->default(0);
            $t->string('reference_type', 191)->nullable();
            $t->unsignedBigInteger('reference_id')->nullable();
            $t->timestamps();
            $t->foreign('realization_id', 'realization_distributions_realization_id_fk')->references('id')->on('realizations')->cascadeOnDelete();
            $t->foreign('account_id', 'realization_distributions_account_id_fk')->references('id')->on('accounts')->restrictOnDelete();
            $t->foreign('ledger_account_id', 'realization_distributions_ledger_account_id_fk')->references('id')->on('ledger_accounts')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('realization_distributions');
    }
};
