<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B7: EXP ফর্ম, ১৪ দিনের সতর্কতা (D07)
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exp_forms', function (Blueprint $t) {
            $t->id();
            $t->string('exp_no', 191); $t->unique('exp_no', 'exp_forms_exp_no_unique');
            $t->unsignedBigInteger('shipment_id')->nullable();
            $t->unsignedBigInteger('commercial_invoice_id')->nullable();
            $t->unsignedBigInteger('account_id')->nullable();
            $t->date('issued_on')->nullable();
            $t->decimal('value', 20, 4)->default(0);
            $t->foreignId('currency_id')->nullable()->constrained('currencies')->restrictOnDelete();
            $t->decimal('exchange_rate', 18, 6)->default(1);
            $t->decimal('base_amount', 20, 2)->default(0);
            $t->date('submit_due_on')->nullable();
            $t->date('submitted_on')->nullable();
            $t->date('repatriation_due_on')->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('shipment_id', 'exp_forms_shipment_id_fk')->references('id')->on('shipments')->restrictOnDelete();
            $t->foreign('commercial_invoice_id', 'exp_forms_commercial_invoice_id_fk')->references('id')->on('commercial_invoices')->restrictOnDelete();
            $t->foreign('account_id', 'exp_forms_account_id_fk')->references('id')->on('accounts')->restrictOnDelete();
            $t->index('submit_due_on', 'exp_forms_submit_due_on_idx');
            $t->index('repatriation_due_on', 'exp_forms_repatriation_due_on_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exp_forms');
    }
};
