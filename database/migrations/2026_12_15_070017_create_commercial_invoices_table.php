<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B7: কমার্শিয়াল ইনভয়েস
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commercial_invoices', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30); $t->unique('code', 'commercial_invoices_code_unique');
            $t->unsignedBigInteger('shipment_id')->nullable();
            $t->unsignedBigInteger('buyer_id')->nullable();
            $t->unsignedBigInteger('lc_id')->nullable()->index(); // FK added in B9 (lcs is created in B8)
            $t->unsignedBigInteger('sales_contract_id')->nullable();
            $t->date('ci_date')->nullable();
            $t->foreignId('currency_id')->nullable()->constrained('currencies')->restrictOnDelete();
            $t->decimal('exchange_rate', 18, 6)->default(1);
            $t->decimal('total', 20, 4)->default(0);
            $t->decimal('base_total', 20, 2)->default(0);
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('shipment_id', 'commercial_invoices_shipment_id_fk')->references('id')->on('shipments')->restrictOnDelete();
            $t->foreign('buyer_id', 'commercial_invoices_buyer_id_fk')->references('id')->on('users')->restrictOnDelete();
            $t->foreign('sales_contract_id', 'commercial_invoices_sales_contract_id_fk')->references('id')->on('sales_contracts')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commercial_invoices');
    }
};
