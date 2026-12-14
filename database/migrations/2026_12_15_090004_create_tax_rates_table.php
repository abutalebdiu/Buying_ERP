<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B9: VAT, AIT, উৎসে কর হার, মেয়াদ সহ
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tax_rates', function (Blueprint $t) {
            $t->id();
            $t->string('tax_type', 30)->nullable();
            $t->string('name', 191)->nullable();
            $t->decimal('rate', 7, 4)->default(0);
            $t->date('effective_from')->nullable();
            $t->date('effective_to')->nullable();
            $t->unsignedBigInteger('ledger_account_id')->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('ledger_account_id', 'tax_rates_ledger_account_id_fk')->references('id')->on('ledger_accounts')->restrictOnDelete();
            $t->index(['tax_type', 'effective_from'], 'tax_rates_tax_type_effective_from_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tax_rates');
    }
};
