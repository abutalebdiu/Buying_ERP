<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B6: PO লাইন, বায়ার অর্ডার লাইনের সাথে জোড়া
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('factory_po_lines', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('factory_po_id');
            $t->unsignedBigInteger('order_detail_id')->nullable();
            $t->decimal('qty', 18, 3)->default(0);
            $t->decimal('price', 20, 4)->default(0);
            $t->decimal('amount', 20, 4)->default(0);
            $t->timestamps();
            $t->foreign('factory_po_id', 'factory_po_lines_factory_po_id_fk')->references('id')->on('factory_pos')->cascadeOnDelete();
            $t->foreign('order_detail_id', 'factory_po_lines_order_detail_id_fk')->references('id')->on('order_details')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('factory_po_lines');
    }
};
