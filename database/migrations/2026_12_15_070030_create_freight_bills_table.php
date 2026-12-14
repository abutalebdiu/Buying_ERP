<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B7: ভাড়া, C&F, পরিবহনের বিল (transports-এর বদলে)
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('freight_bills', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('shipment_id')->nullable();
            $t->unsignedBigInteger('vendor_id')->nullable();
            $t->unsignedBigInteger('cost_head_id')->nullable();
            $t->string('bill_no', 191)->nullable();
            $t->date('bill_on')->nullable();
            $t->decimal('amount', 20, 4)->default(0);
            $t->foreignId('currency_id')->nullable()->constrained('currencies')->restrictOnDelete();
            $t->decimal('exchange_rate', 18, 6)->default(1);
            $t->decimal('base_amount', 20, 2)->default(0);
            $t->decimal('paid_amount', 20, 4)->default(0);
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('shipment_id', 'freight_bills_shipment_id_fk')->references('id')->on('shipments')->restrictOnDelete();
            $t->foreign('vendor_id', 'freight_bills_vendor_id_fk')->references('id')->on('users')->restrictOnDelete();
            $t->foreign('cost_head_id', 'freight_bills_cost_head_id_fk')->references('id')->on('cost_heads')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('freight_bills');
    }
};
