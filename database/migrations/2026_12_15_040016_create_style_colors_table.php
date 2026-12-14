<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B4: স্টাইলের কালার
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('style_colors', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('style_id');
            $t->unsignedBigInteger('color_id')->nullable();
            $t->string('buyer_color_code', 191)->nullable();
            $t->timestamps();
            $t->foreign('style_id', 'style_colors_style_id_fk')->references('id')->on('styles')->cascadeOnDelete();
            $t->foreign('color_id', 'style_colors_color_id_fk')->references('id')->on('colors')->restrictOnDelete();
            $t->unique(['style_id', 'color_id'], 'style_colors_style_id_color_id_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('style_colors');
    }
};
