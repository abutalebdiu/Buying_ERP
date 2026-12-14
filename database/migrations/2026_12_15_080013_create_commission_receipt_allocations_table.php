<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B8: কোন টাকা কোন কমিশন ইনভয়েসে
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commission_receipt_allocations', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('commission_receipt_id');
            $t->unsignedBigInteger('commission_invoice_id')->nullable();
            $t->decimal('amount', 20, 4)->default(0);
            $t->timestamps();
            $t->foreign('commission_receipt_id', 'commission_receipt_allocations_commission_receipt_id_fk')->references('id')->on('commission_receipts')->cascadeOnDelete();
            $t->foreign('commission_invoice_id', 'commission_receipt_allocations_commission_invoice_id_fk')->references('id')->on('commission_invoices')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commission_receipt_allocations');
    }
};
