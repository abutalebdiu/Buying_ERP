<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Step 1 of docs/service-and-banking-plan.md — the contract's tax rates.
 *
 * A customer on a service contract already carries the monthly charge
 * (`amount`). These two sit beside it so the monthly run can raise the same
 * bill the one-call screen would, without anybody retyping a rate twelve
 * times a year.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('users')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'service_vat')) {
                // Per cent, applied to the service charge each month.
                $table->decimal('service_vat', 8, 2)->default(0)->after('amount');
            }

            if (!Schema::hasColumn('users', 'service_ait')) {
                $table->decimal('service_ait', 8, 2)->default(0)->after('service_vat');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('users')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            foreach (['service_vat', 'service_ait'] as $column) {
                if (Schema::hasColumn('users', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
