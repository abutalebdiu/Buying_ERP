<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B4: লিড/সুযোগ পাইপলাইন
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('opportunities', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30); $t->unique('code', 'opportunities_code_unique');
            $t->unsignedBigInteger('buyer_id')->nullable();
            $t->string('title', 191)->nullable();
            $t->string('stage', 30)->nullable();
            $t->decimal('expected_value', 20, 4)->default(0);
            $t->foreignId('currency_id')->nullable()->constrained('currencies')->restrictOnDelete();
            $t->decimal('exchange_rate', 18, 6)->default(1);
            $t->decimal('base_amount', 20, 2)->default(0);
            $t->date('expected_close')->nullable();
            $t->unsignedBigInteger('owner_id')->nullable();
            $t->string('source', 30)->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('buyer_id', 'opportunities_buyer_id_fk')->references('id')->on('users')->restrictOnDelete();
            $t->foreign('owner_id', 'opportunities_owner_id_fk')->references('id')->on('employees')->restrictOnDelete();
            $t->index('stage', 'opportunities_stage_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('opportunities');
    }
};
