<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B7: PI
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proforma_invoices', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30); $t->unique('code', 'proforma_invoices_code_unique');
            $t->unsignedBigInteger('buyer_id')->nullable();
            $t->unsignedBigInteger('order_id')->nullable();
            $t->date('pi_date')->nullable();
            $t->foreignId('currency_id')->nullable()->constrained('currencies')->restrictOnDelete();
            $t->decimal('exchange_rate', 18, 6)->default(1);
            $t->decimal('base_amount', 20, 2)->default(0);
            $t->decimal('total', 20, 4)->default(0);
            $t->unsignedBigInteger('incoterm_id')->nullable();
            $t->unsignedBigInteger('payment_term_id')->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('buyer_id', 'proforma_invoices_buyer_id_fk')->references('id')->on('users')->restrictOnDelete();
            $t->foreign('order_id', 'proforma_invoices_order_id_fk')->references('id')->on('orders')->restrictOnDelete();
            $t->foreign('incoterm_id', 'proforma_invoices_incoterm_id_fk')->references('id')->on('incoterms')->restrictOnDelete();
            $t->foreign('payment_term_id', 'proforma_invoices_payment_term_id_fk')->references('id')->on('payment_terms')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proforma_invoices');
    }
};
