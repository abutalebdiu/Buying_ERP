<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Commission income, export money (realization) and claims (design 7.12, D03, D04, D05).
 *
 * The twelve tables come from batch B8. This adds what the rules need: remarks and bank references,
 * how a bill without an LC is paid (TT, D/P, D/A) and its tenor, the reason for money short-paid,
 * a number and payment date for a factory's due, the stage of a buyer's claim, a date and direct links
 * for credit and debit notes, and the settings with their defaults.
 */
return new class extends Migration
{
    private array $settings = [
        // D05: commission is income when the money comes (default), or when the goods ship (IFRS 15).
        ['commission.income_policy', 'on_receipt', 'string'],
        // Days a commission payer has to pay, counted from the commission invoice date.
        ['commission.due_days', '30', 'number'],
        // Warn this many days before export money or a commission falls due.
        ['realization.warn_days', '30', 'number'],
    ];

    public function up(): void
    {
        Schema::table('commission_invoices', function (Blueprint $t) {
            $t->text('remarks')->nullable()->after('received_amount');
        });
        Schema::table('commission_receipts', function (Blueprint $t) {
            $t->string('bank_ref', 191)->nullable()->after('bank_charges');
            $t->text('remarks')->nullable()->after('bank_ref');
        });
        Schema::table('bill_submissions', function (Blueprint $t) {
            $t->string('payment_mode', 30)->nullable()->after('account_id');
            $t->unsignedInteger('tenor_days')->nullable()->after('payment_mode');
            $t->string('bank_ref', 191)->nullable()->after('due_on');
            $t->text('remarks')->nullable()->after('bank_ref');
        });
        Schema::table('realizations', function (Blueprint $t) {
            $t->text('short_reason')->nullable()->after('short_amount');
            $t->text('remarks')->nullable()->after('prc_no');
        });
        Schema::table('realization_distributions', function (Blueprint $t) {
            // What a share of the money pays: picked directly; reference_type and reference_id follow.
            $t->foreignId('commission_invoice_id')->nullable()->after('reference_id')->constrained('commission_invoices')->nullOnDelete();
            $t->foreignId('factory_payable_id')->nullable()->after('commission_invoice_id')->constrained('factory_payables')->nullOnDelete();
            $t->foreignId('btb_acceptance_id')->nullable()->after('factory_payable_id')->constrained('btb_acceptances')->nullOnDelete();
            $t->foreignId('export_loan_id')->nullable()->after('btb_acceptance_id')->constrained('export_loans')->nullOnDelete();
            $t->string('remarks', 191)->nullable()->after('export_loan_id');
        });
        Schema::table('factory_payables', function (Blueprint $t) {
            $t->string('code', 30)->nullable()->unique()->after('id');
            $t->date('paid_on')->nullable()->after('paid_amount');
            $t->text('remarks')->nullable()->after('paid_on');
        });
        Schema::table('buyer_claims', function (Blueprint $t) {
            $t->string('stage', 30)->default('open')->after('settle_method');
            $t->date('settled_on')->nullable()->after('stage');
            $t->text('description')->nullable()->after('settled_on');
        });
        Schema::table('claim_lines', function (Blueprint $t) {
            $t->string('remarks', 191)->nullable()->after('amount');
        });
        Schema::table('credit_debit_notes', function (Blueprint $t) {
            $t->date('issued_on')->nullable()->after('party_id');
            $t->foreignId('buyer_claim_id')->nullable()->after('reference_id')->constrained('buyer_claims')->nullOnDelete();
            $t->foreignId('commission_invoice_id')->nullable()->after('buyer_claim_id')->constrained('commission_invoices')->nullOnDelete();
            $t->foreignId('factory_payable_id')->nullable()->after('commission_invoice_id')->constrained('factory_payables')->nullOnDelete();
        });
        Schema::table('factory_recoveries', function (Blueprint $t) {
            $t->text('remarks')->nullable()->after('recovered_on');
        });

        foreach ($this->settings as [$key, $value, $type]) {
            if (! DB::table('settings')->where('key', $key)->exists()) {
                DB::table('settings')->insert(['key' => $key, 'group' => explode('.', $key)[0], 'value' => $value, 'type' => $type, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        DB::table('settings')->whereIn('key', array_column($this->settings, 0))->delete();
        Schema::table('factory_recoveries', fn (Blueprint $t) => $t->dropColumn('remarks'));
        Schema::table('credit_debit_notes', function (Blueprint $t) {
            $t->dropConstrainedForeignId('buyer_claim_id');
            $t->dropConstrainedForeignId('commission_invoice_id');
            $t->dropConstrainedForeignId('factory_payable_id');
            $t->dropColumn('issued_on');
        });
        Schema::table('claim_lines', fn (Blueprint $t) => $t->dropColumn('remarks'));
        Schema::table('buyer_claims', fn (Blueprint $t) => $t->dropColumn(['stage', 'settled_on', 'description']));
        Schema::table('factory_payables', function (Blueprint $t) {
            $t->dropUnique(['code']);
            $t->dropColumn(['code', 'paid_on', 'remarks']);
        });
        Schema::table('realization_distributions', function (Blueprint $t) {
            foreach (['commission_invoice_id', 'factory_payable_id', 'btb_acceptance_id', 'export_loan_id'] as $c) {
                $t->dropConstrainedForeignId($c);
            }
            $t->dropColumn('remarks');
        });
        Schema::table('realizations', fn (Blueprint $t) => $t->dropColumn(['short_reason', 'remarks']));
        Schema::table('bill_submissions', fn (Blueprint $t) => $t->dropColumn(['payment_mode', 'tenor_days', 'bank_ref', 'remarks']));
        Schema::table('commission_receipts', fn (Blueprint $t) => $t->dropColumn(['bank_ref', 'remarks']));
        Schema::table('commission_invoices', fn (Blueprint $t) => $t->dropColumn('remarks'));
    }
};
