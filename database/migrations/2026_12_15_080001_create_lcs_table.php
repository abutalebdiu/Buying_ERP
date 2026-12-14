<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B8: নিজের LC আর ফ্যাক্টরির LC (শুধু ট্র্যাকিং), D08
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lcs', function (Blueprint $t) {
            $t->id();
            $t->string('lc_no', 191); $t->unique('lc_no', 'lcs_lc_no_unique');
            $t->string('kind', 30)->nullable();
            $t->boolean('is_own')->default(false);
            $t->unsignedBigInteger('buyer_id')->nullable();
            $t->unsignedBigInteger('beneficiary_id')->nullable();
            $t->string('issuing_bank', 191)->nullable();
            $t->unsignedBigInteger('account_id')->nullable();
            $t->string('lc_type', 30)->nullable();
            $t->foreignId('currency_id')->nullable()->constrained('currencies')->restrictOnDelete();
            $t->decimal('exchange_rate', 18, 6)->default(1);
            $t->decimal('base_amount', 20, 2)->default(0);
            $t->decimal('amount', 20, 4)->default(0);
            $t->decimal('tolerance_pct', 7, 4)->default(0);
            $t->date('issued_on')->nullable();
            $t->date('expires_on')->nullable();
            $t->date('last_ship_on')->nullable();
            $t->integer('presentation_days')->nullable();
            $t->boolean('partial_allowed')->default(false);
            $t->boolean('transship_allowed')->default(false);
            $t->unsignedBigInteger('payment_term_id')->nullable();
            $t->integer('usance_days')->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('buyer_id', 'lcs_buyer_id_fk')->references('id')->on('users')->restrictOnDelete();
            $t->foreign('beneficiary_id', 'lcs_beneficiary_id_fk')->references('id')->on('users')->restrictOnDelete();
            $t->foreign('account_id', 'lcs_account_id_fk')->references('id')->on('accounts')->restrictOnDelete();
            $t->foreign('payment_term_id', 'lcs_payment_term_id_fk')->references('id')->on('payment_terms')->restrictOnDelete();
            $t->index('expires_on', 'lcs_expires_on_idx');
            $t->index('last_ship_on', 'lcs_last_ship_on_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lcs');
    }
};
