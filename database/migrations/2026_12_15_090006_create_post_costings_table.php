<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B9: অর্ডার শেষে আসল খরচ বনাম কস্ট শিট
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('post_costings', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('order_id')->nullable();
            $t->unsignedBigInteger('cost_head_id')->nullable();
            $t->decimal('planned', 20, 4)->default(0);
            $t->decimal('actual', 20, 4)->default(0);
            $t->foreignId('currency_id')->nullable()->constrained('currencies')->restrictOnDelete();
            $t->decimal('exchange_rate', 18, 6)->default(1);
            $t->decimal('base_amount', 20, 2)->default(0);
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('order_id', 'post_costings_order_id_fk')->references('id')->on('orders')->restrictOnDelete();
            $t->foreign('cost_head_id', 'post_costings_cost_head_id_fk')->references('id')->on('cost_heads')->restrictOnDelete();
            $t->unique(['order_id', 'cost_head_id'], 'post_costings_order_id_cost_head_id_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_costings');
    }
};
