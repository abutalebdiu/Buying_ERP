<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B4: বায়ার/ফ্যাক্টরির সাথে কমিশন চুক্তি (D03, D04)
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commission_agreements', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30); $t->unique('code', 'commission_agreements_code_unique');
            $t->unsignedBigInteger('buyer_id')->nullable();
            $t->unsignedBigInteger('factory_id')->nullable();
            $t->string('payer', 30)->nullable();
            $t->string('money_path', 30)->nullable();
            $t->string('basis', 30)->nullable();
            $t->decimal('rate', 18, 6)->default(0);
            $t->unsignedBigInteger('currency_id')->nullable();
            $t->date('valid_from')->nullable();
            $t->date('valid_to')->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('buyer_id', 'commission_agreements_buyer_id_fk')->references('id')->on('users')->restrictOnDelete();
            $t->foreign('factory_id', 'commission_agreements_factory_id_fk')->references('id')->on('users')->restrictOnDelete();
            $t->foreign('currency_id', 'commission_agreements_currency_id_fk')->references('id')->on('currencies')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commission_agreements');
    }
};
