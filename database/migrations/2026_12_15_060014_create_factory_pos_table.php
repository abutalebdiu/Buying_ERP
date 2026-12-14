<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B6: ফ্যাক্টরিকে অর্ডার
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('factory_pos', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30); $t->unique('code', 'factory_pos_code_unique');
            $t->unsignedBigInteger('order_id')->nullable();
            $t->unsignedBigInteger('factory_id')->nullable();
            $t->string('business_model', 30)->nullable();
            $t->date('po_date')->nullable();
            $t->foreignId('currency_id')->nullable()->constrained('currencies')->restrictOnDelete();
            $t->decimal('exchange_rate', 18, 6)->default(1);
            $t->decimal('total', 20, 4)->default(0);
            $t->decimal('base_total', 20, 2)->default(0);
            $t->date('ship_on')->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('order_id', 'factory_pos_order_id_fk')->references('id')->on('orders')->restrictOnDelete();
            $t->foreign('factory_id', 'factory_pos_factory_id_fk')->references('id')->on('users')->restrictOnDelete();
            $t->index(['factory_id', 'status'], 'factory_pos_factory_id_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('factory_pos');
    }
};
