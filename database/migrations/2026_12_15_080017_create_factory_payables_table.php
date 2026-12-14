<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B8: পাস-থ্রু পথে ফ্যাক্টরির পাওনা (D04)
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('factory_payables', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('factory_id')->nullable();
            $t->unsignedBigInteger('order_id')->nullable();
            $t->unsignedBigInteger('realization_id')->nullable();
            $t->foreignId('currency_id')->nullable()->constrained('currencies')->restrictOnDelete();
            $t->decimal('exchange_rate', 18, 6)->default(1);
            $t->decimal('amount', 20, 4)->default(0);
            $t->decimal('base_amount', 20, 2)->default(0);
            $t->date('due_on')->nullable();
            $t->decimal('paid_amount', 20, 4)->default(0);
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('factory_id', 'factory_payables_factory_id_fk')->references('id')->on('users')->restrictOnDelete();
            $t->foreign('order_id', 'factory_payables_order_id_fk')->references('id')->on('orders')->restrictOnDelete();
            $t->foreign('realization_id', 'factory_payables_realization_id_fk')->references('id')->on('realizations')->restrictOnDelete();
            $t->index(['factory_id', 'status'], 'factory_payables_factory_id_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('factory_payables');
    }
};
