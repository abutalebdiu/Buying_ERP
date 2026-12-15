<?php

namespace Database\Seeders\Demo;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Stage 6: sourcing, quality control and inventory.
 *
 *  - SourcingSeeder: factory evaluations and compliance audits, RFQs / quotes / comparative statements (a second person
 *    approves), nominations, factory POs, production reports.
 *  - InventorySeeder: warehouses, bins, lots, material bookings (direct export orders only), GRNs, supplier bills matched to
 *    GRNs, stock transfers, stock counts, reservations.
 *  - QcSeeder: AQL plans, defect codes, inspections with their defects, CAPAs, lab tests.
 */
class SourcingQcSeeder extends Seeder
{
    public function run(): void
    {
        Demo::boot();
        SqData::load();
        DB::transaction(function () {
            (new SourcingSeeder())->handle();
            if (class_exists(InventorySeeder::class)) {
                (new InventorySeeder())->handle();
            }
            if (class_exists(QcSeeder::class)) {
                (new QcSeeder())->handle();
            }
            if (getenv('SQ_DRY')) {
                $this->counts();
                throw new \RuntimeException('SQ_DRY: rolled back on purpose');
            }
        });
        $this->counts();
    }

    private function counts(): void
    {
        $tables = ['factory_evaluations', 'compliance_audits', 'nominations', 'rfqs', 'rfq_quotes', 'comparative_statements', 'factory_pos', 'factory_po_lines', 'material_bookings',
            'production_updates', 'purchses', 'purchase_details', 'warehouses', 'bins', 'lots', 'grns', 'grn_lines', 'invoice_matches', 'stock_movements', 'stock_transfers', 'stock_transfer_lines',
            'stocktakes', 'stocktake_lines', 'reservations', 'aql_plans', 'defect_codes', 'inspections', 'inspection_defects', 'capas', 'lab_tests', 'communications'];
        foreach ($tables as $t) {
            $this->command?->line(sprintf('  %-24s %d', $t, DB::table($t)->count()));
        }
    }
}
