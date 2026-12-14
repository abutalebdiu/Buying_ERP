<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B6: ফ্যাক্টরির কাছে দাম চাওয়া
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rfqs', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30); $t->unique('code', 'rfqs_code_unique');
            $t->unsignedBigInteger('style_id')->nullable();
            $t->unsignedBigInteger('order_id')->nullable();
            $t->decimal('qty', 18, 3)->default(0);
            $t->date('due_on')->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('style_id', 'rfqs_style_id_fk')->references('id')->on('styles')->restrictOnDelete();
            $t->foreign('order_id', 'rfqs_order_id_fk')->references('id')->on('orders')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rfqs');
    }
};
