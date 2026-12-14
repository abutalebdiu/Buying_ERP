<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B7: লট/ব্যাচ
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lots', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('product_id')->nullable();
            $t->string('code', 30)->nullable();
            $t->date('received_on')->nullable();
            $t->date('expires_on')->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('product_id', 'lots_product_id_fk')->references('id')->on('products')->restrictOnDelete();
            $t->unique(['product_id', 'code'], 'lots_product_id_code_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lots');
    }
};
