<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B5: service_invoices: currency and branch
// Only adds columns and foreign keys; no existing column is removed or renamed.
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_invoices', function (Blueprint $t) {
            $t->unsignedBigInteger('currency_id')->nullable();
            $t->decimal('exchange_rate', 18, 6)->default(1);
            $t->decimal('base_total', 20, 2)->default(0);
            $t->unsignedBigInteger('branch_id')->nullable();
            $t->foreign('customer_id', 'service_invoices_customer_id_fk')->references('id')->on('users')->restrictOnDelete();
            $t->foreign('currency_id', 'service_invoices_currency_id_fk')->references('id')->on('currencies')->restrictOnDelete();
            $t->foreign('branch_id', 'service_invoices_branch_id_fk')->references('id')->on('branches')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('service_invoices', function (Blueprint $t) {
            $t->dropForeign('service_invoices_customer_id_fk');
            $t->dropForeign('service_invoices_currency_id_fk');
            $t->dropForeign('service_invoices_branch_id_fk');
        });
        if (Schema::hasIndex('service_invoices', 'service_invoices_customer_id_fk')) {
            Schema::table('service_invoices', fn (Blueprint $t) => $t->dropIndex('service_invoices_customer_id_fk'));
        }
        Schema::table('service_invoices', function (Blueprint $t) {
            $t->dropColumn(['currency_id', 'exchange_rate', 'base_total', 'branch_id']);
        });
    }
};
