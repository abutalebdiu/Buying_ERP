<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Step 1 of docs/service-and-banking-plan.md — a service bill that carries
 * VAT and AIT.
 *
 * The columns are named exactly as `orders` names them, so
 * `App\Lib\DocumentTotals` can do the arithmetic for both and a percentage
 * VAT means the same thing on either screen.
 *
 * `amount` is kept: the monthly generator, `App\Lib\ProfitLoss` and the
 * journal all read it, and it goes on meaning the service charge before tax.
 * `sub_total` is its twin, kept in step, so the shared maths has the name it
 * expects.
 */
return new class extends Migration
{
    private array $permissions = [
        'admin.serviceinvoicepayment.receive' => 'Service Payment Receive Form',
    ];

    public function up(): void
    {
        if (Schema::hasTable('service_invoices')) {
            Schema::table('service_invoices', function (Blueprint $table) {
                if (!Schema::hasColumn('service_invoices', 'date')) {
                    // Its own date. Until now a bill was dated by its month,
                    // or by created_at for a one-call job.
                    $table->date('date')->nullable()->after('invoice_no');
                }

                foreach (['discount', 'ait', 'vat'] as $key) {
                    if (!Schema::hasColumn('service_invoices', $key . '_type')) {
                        $table->enum($key . '_type', ['Fixed', 'Percentage'])->default('Fixed');
                    }
                    if (!Schema::hasColumn('service_invoices', $key)) {
                        $table->decimal($key, 20, 2)->default(0);
                    }
                    if (!Schema::hasColumn('service_invoices', $key . '_amount')) {
                        $table->decimal($key . '_amount', 20, 2)->default(0);
                    }
                }

                foreach (['sub_total', 'totalamount', 'paid_amount', 'less_amount', 'service_due'] as $column) {
                    if (!Schema::hasColumn('service_invoices', $column)) {
                        $table->decimal($column, 20, 2)->default(0);
                    }
                }

                if (!Schema::hasColumn('service_invoices', 'payment_status')) {
                    $table->enum('payment_status', ['Unpaid', 'Partial', 'Paid'])->default('Unpaid');
                }
            });

            // Existing bills: the amount was the whole bill, with no tax on it.
            DB::statement('UPDATE service_invoices
                SET sub_total = amount,
                    totalamount = amount,
                    service_due = amount,
                    date = COALESCE(date, DATE(created_at))
                WHERE totalamount = 0');
        }

        if (Schema::hasTable('service_invoice_payments')) {
            Schema::table('service_invoice_payments', function (Blueprint $table) {
                foreach (['less_amount', 'vat_deducted_amount', 'ait_deducted_amount',
                    'other_less_amount', 'total_amount'] as $column) {
                    if (!Schema::hasColumn('service_invoice_payments', $column)) {
                        $table->decimal($column, 20, 2)->default(0);
                    }
                }

                foreach (['vat_challan_no', 'ait_challan_no'] as $column) {
                    if (!Schema::hasColumn('service_invoice_payments', $column)) {
                        $table->string($column, 60)->nullable();
                    }
                }
            });

            DB::statement('UPDATE service_invoice_payments SET total_amount = amount WHERE total_amount = 0');
        }

        // Tax withheld on a service bill settles 1125, not the goods
        // receivable, so it needs module types of its own.
        if (Schema::hasTable('module_types')) {
            foreach ([36 => 'VAT Deducted at Source (Service)', 37 => 'AIT Deducted at Source (Service)'] as $id => $name) {
                DB::table('module_types')->updateOrInsert(['id' => $id], ['name' => $name]);
            }
        }

        if (!Schema::hasTable('permissions') || !Schema::hasTable('permission_role')) {
            return;
        }

        $roles = DB::table('roles')->pluck('id');

        foreach ($this->permissions as $code => $name) {
            $id = DB::table('permissions')->where('code', $code)->value('id')
                ?: DB::table('permissions')->insertGetId(['name' => $name, 'group' => 'Service', 'code' => $code]);

            foreach ($roles as $roleId) {
                DB::table('permission_role')->updateOrInsert(['permission_id' => $id, 'role_id' => $roleId]);
            }
        }

        Cache::flush();
    }

    public function down(): void
    {
        if (Schema::hasTable('permissions')) {
            $ids = DB::table('permissions')->whereIn('code', array_keys($this->permissions))->pluck('id');
            DB::table('permission_role')->whereIn('permission_id', $ids)->delete();
            DB::table('permissions')->whereIn('id', $ids)->delete();
        }

        DB::table('module_types')->whereIn('id', [36, 37])->delete();

        if (Schema::hasTable('service_invoices')) {
            Schema::table('service_invoices', function (Blueprint $table) {
                foreach (['date', 'discount_type', 'discount', 'discount_amount', 'ait_type', 'ait',
                    'ait_amount', 'vat_type', 'vat', 'vat_amount', 'sub_total', 'totalamount',
                    'paid_amount', 'less_amount', 'service_due', 'payment_status'] as $column) {
                    if (Schema::hasColumn('service_invoices', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }

        if (Schema::hasTable('service_invoice_payments')) {
            Schema::table('service_invoice_payments', function (Blueprint $table) {
                foreach (['less_amount', 'vat_deducted_amount', 'ait_deducted_amount', 'other_less_amount',
                    'total_amount', 'vat_challan_no', 'ait_challan_no'] as $column) {
                    if (Schema::hasColumn('service_invoice_payments', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};
