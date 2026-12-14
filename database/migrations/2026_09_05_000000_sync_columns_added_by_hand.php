<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Columns the live database grew by hand that no migration ever created.
 *
 * Without these a clean `php artisan migrate` builds tables that are missing
 * columns the application reads, and the later add_* migrations fail outright —
 * add_festival_bonus_and_provident_fund does ->after('salary_amount') against an
 * `employees` table whose own migration never created that column.
 *
 * Dated just before the 2026_09_06 migrations so the columns exist by the time
 * anything positions against them. Generated from the live schema by
 * docs/tools/generate_drift_migration.php; every add is guarded, so this is a
 * no-op on the server it came from.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('account_transfers', function (Blueprint $table) {
                if (! Schema::hasColumn('account_transfers', 'tnx_no')) {
                    $table->string('tnx_no', 20)->nullable();
                }
                if (! Schema::hasColumn('account_transfers', 'date')) {
                    $table->date('date')->nullable();
                }
                if (! Schema::hasColumn('account_transfers', 'year')) {
                    $table->integer('year')->nullable();
                }
                if (! Schema::hasColumn('account_transfers', 'from_payment_method_id')) {
                    $table->unsignedInteger('from_payment_method_id');
                }
        });

        Schema::table('conveyance_allowance_payments', function (Blueprint $table) {
                if (! Schema::hasColumn('conveyance_allowance_payments', 'tnx_no')) {
                    $table->string('tnx_no', 20)->nullable();
                }
                if (! Schema::hasColumn('conveyance_allowance_payments', 'note')) {
                    $table->text('note')->nullable();
                }
        });

        Schema::table('customer_advances', function (Blueprint $table) {
                if (! Schema::hasColumn('customer_advances', 'date')) {
                    $table->date('date')->nullable();
                }
                if (! Schema::hasColumn('customer_advances', 'year')) {
                    $table->integer('year')->nullable();
                }
                if (! Schema::hasColumn('customer_advances', 'used_amount')) {
                    $table->double('used_amount')->nullable();
                }
                if (! Schema::hasColumn('customer_advances', 'status')) {
                    $table->enum('status', ['pending','active','inactive','paid'])->default('Active');
                }
        });

        Schema::table('deposit_cash_advances', function (Blueprint $table) {
                if (! Schema::hasColumn('deposit_cash_advances', 'type')) {
                    $table->enum('type', ['old','regular'])->default('Regular');
                }
        });

        Schema::table('deposits', function (Blueprint $table) {
                if (! Schema::hasColumn('deposits', 'tnx_no')) {
                    $table->string('tnx_no', 20)->nullable();
                }
                if (! Schema::hasColumn('deposits', 'date')) {
                    $table->date('date')->nullable();
                }
                if (! Schema::hasColumn('deposits', 'year')) {
                    $table->integer('year')->nullable();
                }
        });

        Schema::table('employees', function (Blueprint $table) {
                if (! Schema::hasColumn('employees', 'department_id')) {
                    $table->bigInteger('department_id')->nullable();
                }
                if (! Schema::hasColumn('employees', 'salary_allow')) {
                    $table->enum('salary_allow', ['yes','no'])->default('Yes');
                }
                if (! Schema::hasColumn('employees', 'salary_amount')) {
                    $table->double('salary_amount')->nullable();
                }
                if (! Schema::hasColumn('employees', 'bonus_eligibility')) {
                    $table->enum('bonus_eligibility', ['yes','no'])->default('Yes');
                }
                if (! Schema::hasColumn('employees', 'loan_amount')) {
                    $table->double('loan_amount')->nullable();
                }
                if (! Schema::hasColumn('employees', 'loan_paid')) {
                    $table->double('loan_paid')->nullable();
                }
                if (! Schema::hasColumn('employees', 'loan_due')) {
                    $table->double('loan_due')->nullable();
                }
                if (! Schema::hasColumn('employees', 'loan_installment')) {
                    $table->double('loan_installment')->nullable();
                }
                if (! Schema::hasColumn('employees', 'opening_pf_amount')) {
                    $table->double('opening_pf_amount')->nullable();
                }
                if (! Schema::hasColumn('employees', 'pf_allow')) {
                    $table->enum('pf_allow', ['yes','no'])->nullable()->default('No');
                }
                if (! Schema::hasColumn('employees', 'pf_amount')) {
                    $table->double('pf_amount')->nullable();
                }
                if (! Schema::hasColumn('employees', 'type')) {
                    $table->enum('type', ['official'])->nullable();
                }
                if (! Schema::hasColumn('employees', 'position')) {
                    $table->integer('position')->nullable();
                }
        });

        Schema::table('expense_payment_histories', function (Blueprint $table) {
                if (! Schema::hasColumn('expense_payment_histories', 'payment_type')) {
                    $table->string('payment_type', 50)->nullable();
                }
                if (! Schema::hasColumn('expense_payment_histories', 'cash_advance_id')) {
                    $table->integer('cash_advance_id')->nullable();
                }
                if (! Schema::hasColumn('expense_payment_histories', 'advance_amount')) {
                    $table->double('advance_amount')->nullable();
                }
                if (! Schema::hasColumn('expense_payment_histories', 'total_amount')) {
                    $table->double('total_amount')->nullable();
                }
        });

        Schema::table('expenses', function (Blueprint $table) {
                if (! Schema::hasColumn('expenses', 'order_id')) {
                    $table->integer('order_id')->nullable();
                }
                if (! Schema::hasColumn('expenses', 'date')) {
                    $table->date('date')->nullable();
                }
                if (! Schema::hasColumn('expenses', 'note')) {
                    $table->text('note')->nullable();
                }
        });

        Schema::table('loans', function (Blueprint $table) {
                if (! Schema::hasColumn('loans', 'year')) {
                    $table->integer('year')->nullable();
                }
                if (! Schema::hasColumn('loans', 'year_id')) {
                    $table->unsignedBigInteger('year_id')->nullable();
                }
                if (! Schema::hasColumn('loans', 'account_id')) {
                    $table->integer('account_id')->nullable();
                }
                if (! Schema::hasColumn('loans', 'note')) {
                    $table->longText('note')->nullable();
                }
                if (! Schema::hasColumn('loans', 'attachment')) {
                    $table->string('attachment', 100)->nullable();
                }
                if (! Schema::hasColumn('loans', 'type')) {
                    $table->enum('type', ['regular','previous'])->default('Regular');
                }
        });

        Schema::table('order_details', function (Blueprint $table) {
                if (! Schema::hasColumn('order_details', 'purchase_price')) {
                    $table->double('purchase_price', 30, 2)->nullable();
                }
                if (! Schema::hasColumn('order_details', 'purchase_total')) {
                    $table->double('purchase_total', 30, 2)->nullable();
                }
                if (! Schema::hasColumn('order_details', 'delivery_qty')) {
                    $table->bigInteger('delivery_qty')->nullable();
                }
                if (! Schema::hasColumn('order_details', 'pending_qty')) {
                    $table->bigInteger('pending_qty')->nullable();
                }
                if (! Schema::hasColumn('order_details', 'remarks')) {
                    $table->text('remarks')->nullable();
                }
        });

        Schema::table('order_payments', function (Blueprint $table) {
                if (! Schema::hasColumn('order_payments', 'year')) {
                    $table->integer('year')->nullable();
                }
                if (! Schema::hasColumn('order_payments', 'customer_id')) {
                    $table->unsignedInteger('customer_id');
                }
                if (! Schema::hasColumn('order_payments', 'payment_type')) {
                    $table->string('payment_type', 50)->nullable();
                }
                if (! Schema::hasColumn('order_payments', 'less_amount')) {
                    $table->double('less_amount', 30, 2)->nullable();
                }
                if (! Schema::hasColumn('order_payments', 'vat_deducted_amount')) {
                    $table->double('vat_deducted_amount')->default(0);
                }
                if (! Schema::hasColumn('order_payments', 'ait_deducted_amount')) {
                    $table->double('ait_deducted_amount')->default(0);
                }
                if (! Schema::hasColumn('order_payments', 'other_less_amount')) {
                    $table->double('other_less_amount')->default(0);
                }
                if (! Schema::hasColumn('order_payments', 'vat_challan_no')) {
                    $table->string('vat_challan_no', 100)->nullable();
                }
                if (! Schema::hasColumn('order_payments', 'ait_challan_no')) {
                    $table->string('ait_challan_no', 100)->nullable();
                }
                if (! Schema::hasColumn('order_payments', 'advance_amount')) {
                    $table->double('advance_amount')->nullable();
                }
                if (! Schema::hasColumn('order_payments', 'total_amount')) {
                    $table->double('total_amount')->nullable();
                }
        });

        Schema::table('order_return_details', function (Blueprint $table) {
                if (! Schema::hasColumn('order_return_details', 'purchase_price')) {
                    $table->double('purchase_price', 30, 2)->nullable();
                }
                if (! Schema::hasColumn('order_return_details', 'purchase_total')) {
                    $table->double('purchase_total', 30, 2)->nullable();
                }
        });

        Schema::table('order_return_payments', function (Blueprint $table) {
                if (! Schema::hasColumn('order_return_payments', 'tnx_no')) {
                    $table->string('tnx_no', 50)->nullable();
                }
        });

        Schema::table('order_returns', function (Blueprint $table) {
                if (! Schema::hasColumn('order_returns', 'purchase_total')) {
                    $table->double('purchase_total', 30, 2)->nullable();
                }
                if (! Schema::hasColumn('order_returns', 'discount_amount')) {
                    $table->double('discount_amount', 30, 2)->nullable();
                }
                if (! Schema::hasColumn('order_returns', 'vat_amount')) {
                    $table->double('vat_amount', 30, 2)->nullable();
                }
                if (! Schema::hasColumn('order_returns', 'ait_amount')) {
                    $table->double('ait_amount', 30, 2)->nullable();
                }
        });

        Schema::table('order_supplier_payments', function (Blueprint $table) {
                if (! Schema::hasColumn('order_supplier_payments', 'purchase_id')) {
                    $table->integer('purchase_id')->nullable();
                }
                if (! Schema::hasColumn('order_supplier_payments', 'payment_type')) {
                    $table->string('payment_type', 20)->nullable();
                }
                if (! Schema::hasColumn('order_supplier_payments', 'advance_amount')) {
                    $table->double('advance_amount')->nullable();
                }
                if (! Schema::hasColumn('order_supplier_payments', 'less_amount')) {
                    $table->double('less_amount')->nullable();
                }
                if (! Schema::hasColumn('order_supplier_payments', 'vat_deducted_amount')) {
                    $table->double('vat_deducted_amount')->default(0);
                }
                if (! Schema::hasColumn('order_supplier_payments', 'ait_deducted_amount')) {
                    $table->double('ait_deducted_amount')->default(0);
                }
                if (! Schema::hasColumn('order_supplier_payments', 'other_less_amount')) {
                    $table->double('other_less_amount')->default(0);
                }
                if (! Schema::hasColumn('order_supplier_payments', 'vat_challan_no')) {
                    $table->string('vat_challan_no', 100)->nullable();
                }
                if (! Schema::hasColumn('order_supplier_payments', 'ait_challan_no')) {
                    $table->string('ait_challan_no', 100)->nullable();
                }
                if (! Schema::hasColumn('order_supplier_payments', 'total_amount')) {
                    $table->double('total_amount')->nullable();
                }
        });

        Schema::table('orders', function (Blueprint $table) {
                if (! Schema::hasColumn('orders', 'invoice_no')) {
                    $table->string('invoice_no', 100)->nullable();
                }
                if (! Schema::hasColumn('orders', 'po_number')) {
                    $table->string('po_number', 100)->nullable();
                }
                if (! Schema::hasColumn('orders', 'po_date')) {
                    $table->date('po_date')->nullable();
                }
                if (! Schema::hasColumn('orders', 'note')) {
                    $table->text('note')->nullable();
                }
                if (! Schema::hasColumn('orders', 'reference_id')) {
                    $table->integer('reference_id')->nullable();
                }
                if (! Schema::hasColumn('orders', 'commission')) {
                    $table->double('commission', 20, 2)->nullable();
                }
                if (! Schema::hasColumn('orders', 'commission_amount')) {
                    $table->double('commission_amount', 30, 2)->nullable();
                }
                if (! Schema::hasColumn('orders', 'purchase_amount')) {
                    $table->double('purchase_amount', 30, 2)->nullable();
                }
                if (! Schema::hasColumn('orders', 'sub_total')) {
                    $table->double('sub_total', 30, 2)->nullable();
                }
                if (! Schema::hasColumn('orders', 'discount_type')) {
                    $table->enum('discount_type', ['fixed','percentage'])->default('Fixed');
                }
                if (! Schema::hasColumn('orders', 'discount')) {
                    $table->double('discount', 30, 2)->nullable();
                }
                if (! Schema::hasColumn('orders', 'discount_amount')) {
                    $table->double('discount_amount', 30, 2)->nullable();
                }
                if (! Schema::hasColumn('orders', 'vat_type')) {
                    $table->enum('vat_type', ['fixed','percentage'])->default('Fixed');
                }
                if (! Schema::hasColumn('orders', 'vat')) {
                    $table->double('vat', 30, 2)->nullable();
                }
                if (! Schema::hasColumn('orders', 'vat_amount')) {
                    $table->double('vat_amount', 30, 2)->nullable();
                }
                if (! Schema::hasColumn('orders', 'ait_type')) {
                    $table->enum('ait_type', ['fixed','percentage'])->nullable()->default('Fixed');
                }
                if (! Schema::hasColumn('orders', 'ait')) {
                    $table->double('ait', 10, 2)->nullable();
                }
                if (! Schema::hasColumn('orders', 'ait_amount')) {
                    $table->double('ait_amount', 30, 2)->nullable();
                }
                if (! Schema::hasColumn('orders', 'return_purchase_amount')) {
                    $table->double('return_purchase_amount', 30, 2)->nullable();
                }
                if (! Schema::hasColumn('orders', 'return_amount')) {
                    $table->double('return_amount', 30, 2)->nullable();
                }
                if (! Schema::hasColumn('orders', 'net_amount')) {
                    $table->double('net_amount', 30, 2)->nullable();
                }
                if (! Schema::hasColumn('orders', 'profit')) {
                    $table->double('profit', 30, 2)->nullable();
                }
                if (! Schema::hasColumn('orders', 'advance_paid_amount')) {
                    $table->double('advance_paid_amount')->nullable();
                }
                if (! Schema::hasColumn('orders', 'paid_amount')) {
                    $table->double('paid_amount', 30, 2)->nullable();
                }
                if (! Schema::hasColumn('orders', 'order_due')) {
                    $table->double('order_due')->nullable();
                }
                if (! Schema::hasColumn('orders', 'previous_due')) {
                    $table->double('previous_due')->nullable();
                }
                if (! Schema::hasColumn('orders', 'customer_due')) {
                    $table->double('customer_due')->nullable();
                }
        });

        Schema::table('product_stocks', function (Blueprint $table) {
                if (! Schema::hasColumn('product_stocks', 'type')) {
                    $table->enum('type', ['purchase','settlement','sales','opening'])->default('purchase');
                }
        });

        Schema::table('products', function (Blueprint $table) {
                if (! Schema::hasColumn('products', 'product_brand_id')) {
                    $table->bigInteger('product_brand_id')->nullable();
                }
                if (! Schema::hasColumn('products', 'country_id')) {
                    $table->unsignedInteger('country_id')->nullable();
                }
        });

        Schema::table('purchses', function (Blueprint $table) {
                if (! Schema::hasColumn('purchses', 'reference_invoice_no')) {
                    $table->string('reference_invoice_no', 100)->nullable();
                }
                if (! Schema::hasColumn('purchses', 'sub_total')) {
                    $table->double('sub_total', 30, 2)->nullable();
                }
                if (! Schema::hasColumn('purchses', 'discount')) {
                    $table->double('discount', 30, 2)->nullable();
                }
                if (! Schema::hasColumn('purchses', 'ait')) {
                    $table->double('ait', 30, 2)->nullable();
                }
                if (! Schema::hasColumn('purchses', 'vat')) {
                    $table->double('vat', 30, 2)->nullable();
                }
                if (! Schema::hasColumn('purchses', 'transport_cost')) {
                    $table->double('transport_cost', 30, 2)->nullable();
                }
                if (! Schema::hasColumn('purchses', 'paid_amount')) {
                    $table->double('paid_amount')->nullable();
                }
                if (! Schema::hasColumn('purchses', 'previous_due')) {
                    $table->double('previous_due')->nullable();
                }
                if (! Schema::hasColumn('purchses', 'order_due')) {
                    $table->double('order_due')->nullable();
                }
                if (! Schema::hasColumn('purchses', 'supplier_due')) {
                    $table->double('supplier_due')->nullable();
                }
        });

        Schema::table('quotation_details', function (Blueprint $table) {
                if (! Schema::hasColumn('quotation_details', 'purchase_price')) {
                    $table->double('purchase_price', 30, 2)->nullable();
                }
                if (! Schema::hasColumn('quotation_details', 'price')) {
                    $table->double('price', 30, 2)->nullable();
                }
                if (! Schema::hasColumn('quotation_details', 'amount')) {
                    $table->double('amount', 30, 2)->nullable();
                }
        });

        Schema::table('quotations', function (Blueprint $table) {
                if (! Schema::hasColumn('quotations', 'customer_id')) {
                    $table->unsignedInteger('customer_id')->nullable();
                }
                if (! Schema::hasColumn('quotations', 'sub_total')) {
                    $table->double('sub_total', 30, 2)->nullable();
                }
                if (! Schema::hasColumn('quotations', 'discount_type')) {
                    $table->enum('discount_type', ['fixed','percentage'])->default('Fixed');
                }
                if (! Schema::hasColumn('quotations', 'discount')) {
                    $table->double('discount', 30, 2)->nullable();
                }
                if (! Schema::hasColumn('quotations', 'discount_amount')) {
                    $table->double('discount_amount', 30, 2)->nullable();
                }
                if (! Schema::hasColumn('quotations', 'ait_type')) {
                    $table->enum('ait_type', ['fixed','percentage'])->nullable();
                }
                if (! Schema::hasColumn('quotations', 'ait')) {
                    $table->double('ait', 30, 2)->nullable();
                }
                if (! Schema::hasColumn('quotations', 'ait_amount')) {
                    $table->double('ait_amount', 30, 2)->nullable();
                }
                if (! Schema::hasColumn('quotations', 'vat_type')) {
                    $table->enum('vat_type', ['fixed','percentage'])->default('Fixed');
                }
                if (! Schema::hasColumn('quotations', 'vat')) {
                    $table->double('vat', 30, 2)->nullable();
                }
                if (! Schema::hasColumn('quotations', 'vat_amount')) {
                    $table->double('vat_amount', 30, 2)->nullable();
                }
                if (! Schema::hasColumn('quotations', 'totalamount')) {
                    $table->double('totalamount', 30, 2)->nullable();
                }
                if (! Schema::hasColumn('quotations', 'note')) {
                    $table->text('note')->nullable();
                }
        });

        Schema::table('salary_advances', function (Blueprint $table) {
                if (! Schema::hasColumn('salary_advances', 'date')) {
                    $table->date('date')->nullable();
                }
                if (! Schema::hasColumn('salary_advances', 'year')) {
                    $table->integer('year')->nullable();
                }
                if (! Schema::hasColumn('salary_advances', 'year_id')) {
                    $table->unsignedBigInteger('year_id')->nullable();
                }
                if (! Schema::hasColumn('salary_advances', 'account_id')) {
                    $table->unsignedInteger('account_id')->nullable();
                }
                if (! Schema::hasColumn('salary_advances', 'note')) {
                    $table->text('note')->nullable();
                }
        });

        Schema::table('salary_bonus_setups', function (Blueprint $table) {
                if (! Schema::hasColumn('salary_bonus_setups', 'year_id')) {
                    $table->unsignedInteger('year_id')->nullable();
                }
        });

        Schema::table('salary_generates', function (Blueprint $table) {
                if (! Schema::hasColumn('salary_generates', 'year_id')) {
                    $table->unsignedInteger('year_id');
                }
                if (! Schema::hasColumn('salary_generates', 'advance_salary_amount')) {
                    $table->double('advance_salary_amount', 30, 2)->nullable();
                }
                if (! Schema::hasColumn('salary_generates', 'arrear_amount')) {
                    $table->decimal('arrear_amount', 15, 2)->default(0.00);
                }
                if (! Schema::hasColumn('salary_generates', 'overtime_amount')) {
                    $table->decimal('overtime_amount', 15, 2)->default(0.00);
                }
                if (! Schema::hasColumn('salary_generates', 'pf_amount')) {
                    $table->double('pf_amount')->nullable();
                }
                if (! Schema::hasColumn('salary_generates', 'tetra_pf_amount')) {
                    $table->double('tetra_pf_amount')->nullable();
                }
                if (! Schema::hasColumn('salary_generates', 'previous_pf_amount')) {
                    $table->double('previous_pf_amount')->nullable();
                }
                if (! Schema::hasColumn('salary_generates', 'total_pf_amount')) {
                    $table->double('total_pf_amount')->nullable();
                }
        });

        Schema::table('salary_payment_histories', function (Blueprint $table) {
                if (! Schema::hasColumn('salary_payment_histories', 'account_id')) {
                    $table->integer('account_id')->nullable();
                }
        });

        Schema::table('service_invoice_payments', function (Blueprint $table) {
                if (! Schema::hasColumn('service_invoice_payments', 'tnx_no')) {
                    $table->string('tnx_no', 50)->nullable();
                }
                if (! Schema::hasColumn('service_invoice_payments', 'date')) {
                    $table->date('date')->nullable();
                }
                if (! Schema::hasColumn('service_invoice_payments', 'year')) {
                    $table->integer('year')->nullable();
                }
        });

        Schema::table('service_invoices', function (Blueprint $table) {
                if (! Schema::hasColumn('service_invoices', 'type')) {
                    $table->enum('type', ['one call','monthy','yearly'])->nullable()->default('One Call');
                }
        });

        Schema::table('sms_configs', function (Blueprint $table) {
                if (! Schema::hasColumn('sms_configs', 'url')) {
                    $table->text('url')->nullable();
                }
                if (! Schema::hasColumn('sms_configs', 'appkey')) {
                    $table->string('appkey', 200)->nullable();
                }
                if (! Schema::hasColumn('sms_configs', 'senderid')) {
                    $table->string('senderid', 255)->nullable();
                }
                if (! Schema::hasColumn('sms_configs', 'email')) {
                    $table->string('email', 100)->nullable();
                }
        });

        Schema::table('sms_histories', function (Blueprint $table) {
                if (! Schema::hasColumn('sms_histories', 'sms_config_id')) {
                    $table->unsignedInteger('sms_config_id');
                }
        });

        Schema::table('supplier_advances', function (Blueprint $table) {
                if (! Schema::hasColumn('supplier_advances', 'date')) {
                    $table->date('date')->nullable();
                }
                if (! Schema::hasColumn('supplier_advances', 'year')) {
                    $table->integer('year')->nullable();
                }
                if (! Schema::hasColumn('supplier_advances', 'used_amount')) {
                    $table->double('used_amount')->nullable();
                }
        });

        Schema::table('transaction_histories', function (Blueprint $table) {
                if (! Schema::hasColumn('transaction_histories', 'date')) {
                    $table->date('date')->nullable();
                }
                if (! Schema::hasColumn('transaction_histories', 'year')) {
                    $table->integer('year')->nullable();
                }
                if (! Schema::hasColumn('transaction_histories', 'advance_amount')) {
                    $table->double('advance_amount')->nullable();
                }
                if (! Schema::hasColumn('transaction_histories', 'main_amount')) {
                    $table->double('main_amount')->nullable();
                }
                if (! Schema::hasColumn('transaction_histories', 'pre_balance')) {
                    $table->double('pre_balance', 30, 2)->nullable();
                }
                if (! Schema::hasColumn('transaction_histories', 'per_balance')) {
                    $table->double('per_balance', 30, 2)->nullable();
                }
        });

        Schema::table('user_infos', function (Blueprint $table) {
                if (! Schema::hasColumn('user_infos', 'nid')) {
                    $table->string('nid', 20)->nullable();
                }
                if (! Schema::hasColumn('user_infos', 'dob')) {
                    $table->date('dob')->nullable();
                }
        });

        Schema::table('warehouses', function (Blueprint $table) {
                if (! Schema::hasColumn('warehouses', 'contact_person_email')) {
                    $table->string('contact_person_email', 255)->nullable();
                }
        });

        Schema::table('withdrawals', function (Blueprint $table) {
                if (! Schema::hasColumn('withdrawals', 'tnx_no')) {
                    $table->string('tnx_no', 20)->nullable();
                }
                if (! Schema::hasColumn('withdrawals', 'date')) {
                    $table->date('date')->nullable();
                }
                if (! Schema::hasColumn('withdrawals', 'year')) {
                    $table->integer('year')->nullable();
                }
        });
    }

    public function down(): void
    {
        // Intentionally irreversible: these columns hold live data, and the
        // tables they belong to predate this migration.
    }
};
