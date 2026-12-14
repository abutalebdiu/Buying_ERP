<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B9 (last): foreign keys whose target table is created in a later batch than the column.
return new class extends Migration
{
    private array $keys = [
        ['order_payments', 'realization_id', 'realizations'],
        ['order_payments', 'commission_receipt_id', 'commission_receipts'],
        ['order_supplier_payments', 'factory_payable_id', 'factory_payables'],
        ['order_supplier_payments', 'factory_po_id', 'factory_pos'],
        ['order_returns', 'buyer_claim_id', 'buyer_claims'],
        ['commercial_invoices', 'lc_id', 'lcs'],
        ['product_stocks', 'lot_id', 'lots'],
        ['product_stocks', 'bin_id', 'bins'],
    ];

    public function up(): void
    {
        foreach ($this->keys as [$table, $col, $ref]) {
            Schema::table($table, function (Blueprint $t) use ($table, $col, $ref) {
                $t->foreign($col, "{$table}_{$col}_fk")->references('id')->on($ref)->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach ($this->keys as [$table, $col, $ref]) {
            Schema::table($table, function (Blueprint $t) use ($table, $col) {
                $t->dropForeign("{$table}_{$col}_fk");
            });
        }
    }
};
