<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B4: FOB দাম কীভাবে এলো
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cost_sheets', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30); $t->unique('code', 'cost_sheets_code_unique');
            $t->unsignedBigInteger('style_id')->nullable();
            $t->unsignedBigInteger('buyer_id')->nullable();
            $t->string('business_model', 30)->nullable();
            $t->foreignId('currency_id')->nullable()->constrained('currencies')->restrictOnDelete();
            $t->decimal('exchange_rate', 18, 6)->default(1);
            $t->decimal('base_amount', 20, 2)->default(0);
            $t->decimal('qty', 18, 3)->default(0);
            $t->decimal('factory_price', 20, 4)->default(0);
            $t->string('commission_basis', 30)->nullable();
            $t->decimal('commission_rate', 18, 6)->default(0);
            $t->decimal('target_price', 20, 4)->default(0);
            $t->decimal('final_price', 20, 4)->default(0);
            $t->integer('revision')->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('style_id', 'cost_sheets_style_id_fk')->references('id')->on('styles')->restrictOnDelete();
            $t->foreign('buyer_id', 'cost_sheets_buyer_id_fk')->references('id')->on('users')->restrictOnDelete();
            $t->index(['style_id', 'status'], 'cost_sheets_style_id_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cost_sheets');
    }
};
