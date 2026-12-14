<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B4: স্টাইল লাইব্রেরি
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('styles', function (Blueprint $t) {
            $t->id();
            $t->string('style_no', 191)->nullable();
            $t->unsignedBigInteger('buyer_id')->nullable();
            $t->unsignedBigInteger('buyer_brand_id')->nullable();
            $t->unsignedBigInteger('season_id')->nullable();
            $t->unsignedBigInteger('product_category_id')->nullable();
            $t->unsignedBigInteger('product_id')->nullable();
            $t->string('description', 191)->nullable();
            $t->string('gender', 30)->nullable();
            $t->string('composition', 191)->nullable();
            $t->integer('gsm')->nullable();
            $t->unsignedBigInteger('size_set_id')->nullable();
            $t->unsignedBigInteger('hs_code_id')->nullable();
            $t->unsignedBigInteger('uom_id')->nullable();
            $t->string('image', 191)->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('buyer_id', 'styles_buyer_id_fk')->references('id')->on('users')->restrictOnDelete();
            $t->foreign('buyer_brand_id', 'styles_buyer_brand_id_fk')->references('id')->on('buyer_brands')->restrictOnDelete();
            $t->foreign('season_id', 'styles_season_id_fk')->references('id')->on('seasons')->restrictOnDelete();
            $t->foreign('product_category_id', 'styles_product_category_id_fk')->references('id')->on('product_categories')->restrictOnDelete();
            $t->foreign('product_id', 'styles_product_id_fk')->references('id')->on('products')->restrictOnDelete();
            $t->foreign('size_set_id', 'styles_size_set_id_fk')->references('id')->on('size_sets')->restrictOnDelete();
            $t->foreign('hs_code_id', 'styles_hs_code_id_fk')->references('id')->on('hs_codes')->restrictOnDelete();
            $t->foreign('uom_id', 'styles_uom_id_fk')->references('id')->on('uoms')->restrictOnDelete();
            $t->unique(['buyer_id', 'style_no'], 'styles_buyer_id_style_no_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('styles');
    }
};
