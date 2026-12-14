<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Step 2 of docs/service-and-banking-plan.md — tax withheld on a service bill.
 *
 * Economically it is the same as tax withheld on a sale: the customer keeps it
 * and gives you a challan, so it lands in the same holding accounts. What
 * differs is which receivable it settles — 1125 for service, not 1120 for
 * goods — and that is decided by the module id, so `direction` needs a third
 * value to carry it.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tax_deductions')) {
            DB::statement("ALTER TABLE tax_deductions
                MODIFY direction ENUM('sales','purchase','service') NOT NULL");
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('tax_deductions')) {
            return;
        }

        DB::table('tax_deductions')->where('direction', 'service')->delete();
        DB::statement("ALTER TABLE tax_deductions MODIFY direction ENUM('sales','purchase') NOT NULL");
    }
};
