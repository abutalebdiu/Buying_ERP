<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B4: ইনকোয়ারির স্টাইল ও পরিমাণ
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inquiry_items', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('inquiry_id');
            $t->unsignedBigInteger('style_id')->nullable();
            $t->decimal('qty', 18, 3)->default(0);
            $t->unsignedBigInteger('uom_id')->nullable();
            $t->decimal('target_price', 20, 4)->default(0);
            $t->timestamps();
            $t->foreign('inquiry_id', 'inquiry_items_inquiry_id_fk')->references('id')->on('inquiries')->cascadeOnDelete();
            $t->foreign('style_id', 'inquiry_items_style_id_fk')->references('id')->on('styles')->restrictOnDelete();
            $t->foreign('uom_id', 'inquiry_items_uom_id_fk')->references('id')->on('uoms')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inquiry_items');
    }
};
