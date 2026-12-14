<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B7: কার্টন রেঞ্জ ও সাইজ অনুপাত
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cartons', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('packing_list_id');
            $t->integer('carton_from')->nullable();
            $t->integer('carton_to')->nullable();
            $t->unsignedBigInteger('order_detail_id')->nullable();
            $t->unsignedBigInteger('color_id')->nullable();
            $t->json('size_ratio')->nullable();
            $t->integer('pcs_per_carton')->nullable();
            $t->decimal('net_kg', 18, 3)->default(0);
            $t->decimal('gross_kg', 18, 3)->default(0);
            $t->string('dims', 191)->nullable();
            $t->timestamps();
            $t->foreign('packing_list_id', 'cartons_packing_list_id_fk')->references('id')->on('packing_lists')->cascadeOnDelete();
            $t->foreign('order_detail_id', 'cartons_order_detail_id_fk')->references('id')->on('order_details')->restrictOnDelete();
            $t->foreign('color_id', 'cartons_color_id_fk')->references('id')->on('colors')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cartons');
    }
};
