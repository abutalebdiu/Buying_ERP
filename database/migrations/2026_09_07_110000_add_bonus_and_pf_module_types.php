<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Ledger module types for the two new money movements.
 *
 * Every transaction_histories row names the module that produced it, and
 * SyncsLedger matches on that id when a record is edited — so a new kind of
 * payment needs its own id or its ledger rows become indistinguishable from
 * another module's.
 */
return new class extends Migration
{
    private array $types = [
        26 => ['name' => 'Festival Bonus Payment', 'short_code' => 'FBP'],
        27 => ['name' => 'Provident Fund',         'short_code' => 'PF'],
    ];

    public function up(): void
    {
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
        // Only remove them if nothing in the ledger refers to them.
        foreach (array_keys($this->types) as $id) {
            if (!DB::table('transaction_histories')->where('module_id', $id)->exists()) {
                DB::table('module_types')->where('id', $id)->delete();
            }
        }
    }
};
