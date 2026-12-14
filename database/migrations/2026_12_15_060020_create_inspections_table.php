<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B6: ইনলাইন, প্রি-ফাইনাল, ফাইনাল ইন্সপেকশন
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inspections', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30); $t->unique('code', 'inspections_code_unique');
            $t->unsignedBigInteger('order_id')->nullable();
            $t->unsignedBigInteger('order_delivery_id')->nullable();
            $t->unsignedBigInteger('factory_id')->nullable();
            $t->string('type', 30)->nullable();
            $t->date('inspected_on')->nullable();
            $t->unsignedBigInteger('inspector_id')->nullable();
            $t->unsignedBigInteger('third_party_id')->nullable();
            $t->unsignedBigInteger('aql_plan_id')->nullable();
            $t->decimal('lot_qty', 18, 3)->default(0);
            $t->decimal('sample_qty', 18, 3)->default(0);
            $t->integer('critical')->nullable();
            $t->integer('major')->nullable();
            $t->integer('minor')->nullable();
            $t->string('result', 30)->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('order_id', 'inspections_order_id_fk')->references('id')->on('orders')->restrictOnDelete();
            $t->foreign('order_delivery_id', 'inspections_order_delivery_id_fk')->references('id')->on('order_deliveries')->restrictOnDelete();
            $t->foreign('factory_id', 'inspections_factory_id_fk')->references('id')->on('users')->restrictOnDelete();
            $t->foreign('inspector_id', 'inspections_inspector_id_fk')->references('id')->on('employees')->restrictOnDelete();
            $t->foreign('third_party_id', 'inspections_third_party_id_fk')->references('id')->on('users')->restrictOnDelete();
            $t->foreign('aql_plan_id', 'inspections_aql_plan_id_fk')->references('id')->on('aql_plans')->restrictOnDelete();
            $t->index(['order_id', 'type'], 'inspections_order_id_type_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inspections');
    }
};
