<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B6: অর্ডারের আসল সময়সূচি
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ta_tasks', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('order_id')->nullable();
            $t->unsignedBigInteger('ta_template_task_id')->nullable();
            $t->string('name', 191)->nullable();
            $t->date('planned_on')->nullable();
            $t->date('actual_on')->nullable();
            $t->unsignedBigInteger('responsible_id')->nullable();
            $t->unsignedBigInteger('delay_reason_id')->nullable();
            $t->text('remarks')->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('order_id', 'ta_tasks_order_id_fk')->references('id')->on('orders')->restrictOnDelete();
            $t->foreign('ta_template_task_id', 'ta_tasks_ta_template_task_id_fk')->references('id')->on('ta_template_tasks')->restrictOnDelete();
            $t->foreign('responsible_id', 'ta_tasks_responsible_id_fk')->references('id')->on('employees')->restrictOnDelete();
            $t->foreign('delay_reason_id', 'ta_tasks_delay_reason_id_fk')->references('id')->on('delay_reasons')->restrictOnDelete();
            $t->index(['order_id', 'planned_on'], 'ta_tasks_order_id_planned_on_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ta_tasks');
    }
};
