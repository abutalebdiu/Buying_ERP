<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B9: কোন ঘটনায় কোন লেজারে ডেবিট-ক্রেডিট (D14)
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('posting_rules', function (Blueprint $t) {
            $t->id();
            $t->string('event', 30)->nullable();
            $t->string('business_model', 30)->nullable();
            $t->string('money_path', 30)->nullable();
            $t->unsignedBigInteger('debit_ledger_id')->nullable();
            $t->unsignedBigInteger('credit_ledger_id')->nullable();
            $t->string('description', 191)->nullable();
            $t->boolean('is_active')->default(false);
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('debit_ledger_id', 'posting_rules_debit_ledger_id_fk')->references('id')->on('ledger_accounts')->restrictOnDelete();
            $t->foreign('credit_ledger_id', 'posting_rules_credit_ledger_id_fk')->references('id')->on('ledger_accounts')->restrictOnDelete();
            $t->unique(['event', 'business_model', 'money_path'], 'posting_rules_event_business_model_money_path_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('posting_rules');
    }
};
