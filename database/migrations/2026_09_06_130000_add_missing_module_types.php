<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * `module_types` is the registry behind `transaction_histories.module_id`, and the
 * transaction-history screen renders `optional($item->moduletype)->name` from it.
 *
 * Six modules were writing ledger rows with an id that either belonged to a
 * different module or did not exist in the registry at all, so those rows were
 * labelled with the wrong name — and, worse, two rows from different modules could
 * be indistinguishable, because a delete matches on module_id + module_invoice_id.
 *
 * This adds the missing registry entries. The matching controller corrections are
 * in the same change set.
 *
 * Safe to run now: `transaction_histories` is empty, so no historical row has to be
 * re-pointed. If that ever stops being true, back-fill the old ids first.
 */
return new class extends Migration
{
    private array $types = [
        20 => ['name' => 'Cash Advance Deposit',  'short_code' => 'CAD'],
        21 => ['name' => 'Cash Advance Return',   'short_code' => 'CAR'],
        22 => ['name' => 'Official Loan',         'short_code' => 'OFL'],
        23 => ['name' => 'Customer Loan',         'short_code' => 'CSL'],
        24 => ['name' => 'Customer Loan Payment', 'short_code' => 'CLP'],
        25 => ['name' => 'Official Loan Payment', 'short_code' => 'OLP'],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('module_types')) {
            return;
        }

        $columns = Schema::getColumnListing('module_types');

        foreach ($this->types as $id => $type) {
            if (DB::table('module_types')->where('id', $id)->exists()) {
                continue;
            }

            $row = ['id' => $id] + array_intersect_key($type, array_flip($columns));

            if (in_array('status', $columns, true))     $row['status'] = 'Active';
            if (in_array('entry_id', $columns, true))   $row['entry_id'] = 1;
            if (in_array('created_at', $columns, true)) { $row['created_at'] = now(); $row['updated_at'] = now(); }

            DB::table('module_types')->insert($row);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('module_types')) {
            return;
        }

        DB::table('module_types')->whereIn('id', array_keys($this->types))->delete();
    }
};
