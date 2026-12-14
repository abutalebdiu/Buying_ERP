<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B6: ফ্যাক্টরির দেওয়া দাম
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rfq_quotes', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('rfq_id');
            $t->unsignedBigInteger('factory_id')->nullable();
            $t->decimal('price', 20, 4)->default(0);
            $t->foreignId('currency_id')->nullable()->constrained('currencies')->restrictOnDelete();
            $t->decimal('exchange_rate', 18, 6)->default(1);
            $t->decimal('base_amount', 20, 2)->default(0);
            $t->integer('lead_days')->nullable();
            $t->date('valid_until')->nullable();
            $t->timestamps();
            $t->foreign('rfq_id', 'rfq_quotes_rfq_id_fk')->references('id')->on('rfqs')->cascadeOnDelete();
            $t->foreign('factory_id', 'rfq_quotes_factory_id_fk')->references('id')->on('users')->restrictOnDelete();
            $t->unique(['rfq_id', 'factory_id'], 'rfq_quotes_rfq_id_factory_id_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rfq_quotes');
    }
};
