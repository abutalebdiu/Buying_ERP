<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B9: নগদ আসা-যাওয়ার পূর্বাভাস
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_forecasts', function (Blueprint $t) {
            $t->id();
            $t->date('forecast_on')->nullable();
            $t->unsignedBigInteger('account_id')->nullable();
            $t->string('direction', 30)->nullable();
            $t->string('source_type', 191)->nullable();
            $t->unsignedBigInteger('source_id')->nullable();
            $t->decimal('amount', 20, 4)->default(0);
            $t->foreignId('currency_id')->nullable()->constrained('currencies')->restrictOnDelete();
            $t->decimal('exchange_rate', 18, 6)->default(1);
            $t->decimal('base_amount', 20, 2)->default(0);
            $t->decimal('probability', 7, 4)->default(0);
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('account_id', 'cash_forecasts_account_id_fk')->references('id')->on('accounts')->restrictOnDelete();
            $t->index('forecast_on', 'cash_forecasts_forecast_on_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_forecasts');
    }
};
