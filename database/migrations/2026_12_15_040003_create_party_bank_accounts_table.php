<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B4: ফ্যাক্টরি/সাপ্লায়ারের ব্যাংক হিসাব (বদল হলে অনুমোদন লাগবে)
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('party_bank_accounts', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id')->nullable();
            $t->string('bank_name', 191)->nullable();
            $t->string('branch_name', 191)->nullable();
            $t->string('account_name', 191)->nullable();
            $t->string('account_no', 191)->nullable();
            $t->string('swift', 191)->nullable();
            $t->unsignedBigInteger('currency_id')->nullable();
            $t->unsignedBigInteger('verified_by')->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('user_id', 'party_bank_accounts_user_id_fk')->references('id')->on('users')->restrictOnDelete();
            $t->foreign('currency_id', 'party_bank_accounts_currency_id_fk')->references('id')->on('currencies')->restrictOnDelete();
            $t->foreign('verified_by', 'party_bank_accounts_verified_by_fk')->references('id')->on('admins')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('party_bank_accounts');
    }
};
