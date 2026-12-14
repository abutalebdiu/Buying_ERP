<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B7: LC ছাড়া রপ্তানির চুক্তি (BTB খোলায় লাগে)
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales_contracts', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30); $t->unique('code', 'sales_contracts_code_unique');
            $t->unsignedBigInteger('buyer_id')->nullable();
            $t->date('contract_on')->nullable();
            $t->foreignId('currency_id')->nullable()->constrained('currencies')->restrictOnDelete();
            $t->decimal('exchange_rate', 18, 6)->default(1);
            $t->decimal('base_amount', 20, 2)->default(0);
            $t->decimal('value', 20, 4)->default(0);
            $t->decimal('tolerance_pct', 7, 4)->default(0);
            $t->unsignedBigInteger('payment_term_id')->nullable();
            $t->date('expires_on')->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('buyer_id', 'sales_contracts_buyer_id_fk')->references('id')->on('users')->restrictOnDelete();
            $t->foreign('payment_term_id', 'sales_contracts_payment_term_id_fk')->references('id')->on('payment_terms')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_contracts');
    }
};
