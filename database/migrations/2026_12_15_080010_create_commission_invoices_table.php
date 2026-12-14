<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B8: শিপমেন্টে কমিশন দাবি; মেমো পাওনা (D05)
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commission_invoices', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30); $t->unique('code', 'commission_invoices_code_unique');
            $t->unsignedBigInteger('payer_id')->nullable();
            $t->unsignedBigInteger('order_id')->nullable();
            $t->unsignedBigInteger('shipment_id')->nullable();
            $t->unsignedBigInteger('commission_agreement_id')->nullable();
            $t->date('invoice_on')->nullable();
            $t->foreignId('currency_id')->nullable()->constrained('currencies')->restrictOnDelete();
            $t->decimal('exchange_rate', 18, 6)->default(1);
            $t->decimal('amount', 20, 4)->default(0);
            $t->decimal('base_amount', 20, 2)->default(0);
            $t->date('due_on')->nullable();
            $t->decimal('received_amount', 20, 4)->default(0);
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('payer_id', 'commission_invoices_payer_id_fk')->references('id')->on('users')->restrictOnDelete();
            $t->foreign('order_id', 'commission_invoices_order_id_fk')->references('id')->on('orders')->restrictOnDelete();
            $t->foreign('shipment_id', 'commission_invoices_shipment_id_fk')->references('id')->on('shipments')->restrictOnDelete();
            $t->foreign('commission_agreement_id', 'commission_invoices_commission_agreement_id_fk')->references('id')->on('commission_agreements')->restrictOnDelete();
            $t->index(['payer_id', 'status'], 'commission_invoices_payer_id_status_idx');
            $t->index('due_on', 'commission_invoices_due_on_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commission_invoices');
    }
};
