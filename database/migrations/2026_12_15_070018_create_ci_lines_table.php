<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B7: ইনভয়েস লাইন
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ci_lines', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('commercial_invoice_id');
            $t->unsignedBigInteger('order_detail_id')->nullable();
            $t->string('description', 191)->nullable();
            $t->unsignedBigInteger('hs_code_id')->nullable();
            $t->decimal('qty', 18, 3)->default(0);
            $t->unsignedBigInteger('uom_id')->nullable();
            $t->decimal('unit_price', 20, 4)->default(0);
            $t->decimal('amount', 20, 4)->default(0);
            $t->timestamps();
            $t->foreign('commercial_invoice_id', 'ci_lines_commercial_invoice_id_fk')->references('id')->on('commercial_invoices')->cascadeOnDelete();
            $t->foreign('order_detail_id', 'ci_lines_order_detail_id_fk')->references('id')->on('order_details')->restrictOnDelete();
            $t->foreign('hs_code_id', 'ci_lines_hs_code_id_fk')->references('id')->on('hs_codes')->restrictOnDelete();
            $t->foreign('uom_id', 'ci_lines_uom_id_fk')->references('id')->on('uoms')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ci_lines');
    }
};
