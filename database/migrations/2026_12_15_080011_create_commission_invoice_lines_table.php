<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B8: লাইনভিত্তিক কমিশন
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commission_invoice_lines', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('commission_invoice_id');
            $t->unsignedBigInteger('order_detail_id')->nullable();
            $t->decimal('qty', 18, 3)->default(0);
            $t->string('basis', 30)->nullable();
            $t->decimal('rate', 18, 6)->default(0);
            $t->decimal('amount', 20, 4)->default(0);
            $t->timestamps();
            $t->foreign('commission_invoice_id', 'commission_invoice_lines_commission_invoice_id_fk')->references('id')->on('commission_invoices')->cascadeOnDelete();
            $t->foreign('order_detail_id', 'commission_invoice_lines_order_detail_id_fk')->references('id')->on('order_details')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commission_invoice_lines');
    }
};
