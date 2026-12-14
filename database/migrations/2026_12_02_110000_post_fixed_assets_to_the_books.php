<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * ACC-02 of docs/audit-2026-12-02.md — fixed assets never reached the books.
 *
 * Buying an asset wrote a register row and nothing else, while disposal credited
 * the asset account with a cost that had never been debited. An asset now says how
 * it was paid for:
 *
 *   account_id + payment_method_id   paid out of a cash or bank account (a cash book row)
 *   funded_by_capital                the owner's contribution, or already owned: Dr asset / Cr Capital
 *
 * and, on disposal, which account the proceeds went into.
 *
 * Two cash book modules, because every row there names the module that wrote it.
 */
return new class extends Migration
{
    private array $types = [
        38 => ['name' => 'Fixed Asset Purchase', 'short_code' => 'FAP'],
        39 => ['name' => 'Fixed Asset Sale',     'short_code' => 'FAS'],
    ];

    public function up(): void
    {
        if (Schema::hasTable('assets')) {
            Schema::table('assets', function (Blueprint $table) {
                if (!Schema::hasColumn('assets', 'account_id')) {
                    $table->unsignedBigInteger('account_id')->nullable()->index()->after('ledger_account_id');
                }
                if (!Schema::hasColumn('assets', 'payment_method_id')) {
                    $table->unsignedBigInteger('payment_method_id')->nullable()->after('account_id');
                }
                if (!Schema::hasColumn('assets', 'funded_by_capital')) {
                    $table->boolean('funded_by_capital')->default(false)->after('payment_method_id');
                }
                if (!Schema::hasColumn('assets', 'disposal_account_id')) {
                    $table->unsignedBigInteger('disposal_account_id')->nullable()->index()->after('disposal_amount');
                }
                if (!Schema::hasColumn('assets', 'disposal_payment_method_id')) {
                    $table->unsignedBigInteger('disposal_payment_method_id')->nullable()->after('disposal_account_id');
                }
            });
        }

        foreach ($this->types as $id => $type) {
            if (DB::table('module_types')->where('id', $id)->exists()) {
                continue;
            }

            DB::table('module_types')->insert([
                'id'         => $id,
                'name'       => $type['name'],
                'short_code' => $type['short_code'],
                'status'     => 'Active',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        foreach (array_keys($this->types) as $id) {
            if (!DB::table('transaction_histories')->where('module_id', $id)->exists()) {
                DB::table('module_types')->where('id', $id)->delete();
            }
        }

        if (Schema::hasTable('assets')) {
            Schema::table('assets', function (Blueprint $table) {
                foreach (['disposal_payment_method_id', 'disposal_account_id', 'funded_by_capital', 'payment_method_id', 'account_id'] as $column) {
                    if (Schema::hasColumn('assets', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};
