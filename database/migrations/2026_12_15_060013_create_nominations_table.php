<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B6: অর্ডার লাইনে ফ্যাক্টরি নমিনেশন
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nominations', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('order_detail_id')->nullable();
            $t->unsignedBigInteger('factory_id')->nullable();
            $t->decimal('qty', 18, 3)->default(0);
            $t->decimal('factory_price', 20, 4)->default(0);
            $t->foreignId('currency_id')->nullable()->constrained('currencies')->restrictOnDelete();
            $t->decimal('exchange_rate', 18, 6)->default(1);
            $t->decimal('base_amount', 20, 2)->default(0);
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('order_detail_id', 'nominations_order_detail_id_fk')->references('id')->on('order_details')->restrictOnDelete();
            $t->foreign('factory_id', 'nominations_factory_id_fk')->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nominations');
    }
};
