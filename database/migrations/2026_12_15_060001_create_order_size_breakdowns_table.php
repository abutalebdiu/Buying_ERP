<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B6: অর্ডার লাইনের কালার-সাইজ পরিমাণ
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_size_breakdowns', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('order_detail_id');
            $t->unsignedBigInteger('color_id')->nullable();
            $t->unsignedBigInteger('size_id')->nullable();
            $t->decimal('qty', 18, 3)->default(0);
            $t->decimal('price', 20, 4)->default(0);
            $t->timestamps();
            $t->foreign('order_detail_id', 'order_size_breakdowns_order_detail_id_fk')->references('id')->on('order_details')->cascadeOnDelete();
            $t->foreign('color_id', 'order_size_breakdowns_color_id_fk')->references('id')->on('colors')->restrictOnDelete();
            $t->foreign('size_id', 'order_size_breakdowns_size_id_fk')->references('id')->on('sizes')->restrictOnDelete();
            $t->unique(['order_detail_id', 'color_id', 'size_id'], 'order_size_breakdowns_order_detail_id_color_id_size_id_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_size_breakdowns');
    }
};
