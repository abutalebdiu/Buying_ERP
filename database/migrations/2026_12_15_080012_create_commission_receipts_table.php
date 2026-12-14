<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B8: কমিশন টাকা পাওয়া; এখানেই আয় (D05)
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commission_receipts', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30); $t->unique('code', 'commission_receipts_code_unique');
            $t->unsignedBigInteger('payer_id')->nullable();
            $t->unsignedBigInteger('account_id')->nullable();
            $t->date('received_on')->nullable();
            $t->foreignId('currency_id')->nullable()->constrained('currencies')->restrictOnDelete();
            $t->decimal('exchange_rate', 18, 6)->default(1);
            $t->decimal('amount', 20, 4)->default(0);
            $t->decimal('base_amount', 20, 2)->default(0);
            $t->decimal('bank_charges', 20, 4)->default(0);
            $t->unsignedBigInteger('journal_entry_id')->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('payer_id', 'commission_receipts_payer_id_fk')->references('id')->on('users')->restrictOnDelete();
            $t->foreign('account_id', 'commission_receipts_account_id_fk')->references('id')->on('accounts')->restrictOnDelete();
            $t->foreign('journal_entry_id', 'commission_receipts_journal_entry_id_fk')->references('id')->on('journal_entries')->restrictOnDelete();
            $t->index('received_on', 'commission_receipts_received_on_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commission_receipts');
    }
};
