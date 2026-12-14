<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B4: সেটের সাইজ, ক্রম অনুযায়ী
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('size_set_items', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('size_set_id');
            $t->unsignedBigInteger('size_id')->nullable();
            $t->integer('sort')->nullable();
            $t->timestamps();
            $t->foreign('size_set_id', 'size_set_items_size_set_id_fk')->references('id')->on('size_sets')->cascadeOnDelete();
            $t->foreign('size_id', 'size_set_items_size_id_fk')->references('id')->on('sizes')->restrictOnDelete();
            $t->unique(['size_set_id', 'size_id'], 'size_set_items_size_set_id_size_id_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('size_set_items');
    }
};
