<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B8: ফ্যাক্টরি থেকে ক্লেইম আদায়
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('factory_recoveries', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('buyer_claim_id')->nullable();
            $t->unsignedBigInteger('factory_id')->nullable();
            $t->decimal('amount', 20, 4)->default(0);
            $t->foreignId('currency_id')->nullable()->constrained('currencies')->restrictOnDelete();
            $t->decimal('exchange_rate', 18, 6)->default(1);
            $t->decimal('base_amount', 20, 2)->default(0);
            $t->string('method', 30)->nullable();
            $t->date('recovered_on')->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('buyer_claim_id', 'factory_recoveries_buyer_claim_id_fk')->references('id')->on('buyer_claims')->restrictOnDelete();
            $t->foreign('factory_id', 'factory_recoveries_factory_id_fk')->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('factory_recoveries');
    }
};
