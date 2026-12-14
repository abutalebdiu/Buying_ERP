<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B2: দৈনিক রেট, হাতে দেওয়া
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exchange_rates', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('currency_id')->nullable();
            $t->date('rate_date')->nullable();
            $t->decimal('rate', 18, 6)->default(0);
            $t->decimal('buy_rate', 18, 6)->default(0);
            $t->decimal('sell_rate', 18, 6)->default(0);
            $t->string('source', 30)->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('currency_id', 'exchange_rates_currency_id_fk')->references('id')->on('currencies')->restrictOnDelete();
            $t->unique(['currency_id', 'rate_date'], 'exchange_rates_currency_id_rate_date_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exchange_rates');
    }
};
