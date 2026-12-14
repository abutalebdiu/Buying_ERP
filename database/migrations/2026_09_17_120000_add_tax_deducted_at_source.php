<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * VAT / AIT deducted at source.
 *
 * A customer paying an invoice withholds VAT and/or AIT and deposits it to the
 * government on our behalf, handing over a Mushak 6.6 certificate or a treasury
 * challan. The shortfall is NOT a due — the invoice is settled — so it has
 * always been recordable through order_payments.less_amount, which already
 * counts toward Order::paidamount() without touching any account balance.
 *
 * What was missing is the breakdown: one lump `less_amount` cannot be filed,
 * because VDS is claimed against VAT payable and AIT against income tax, each
 * needing its own challan reference.
 *
 * `less_amount` is KEPT as the total (vat + ait + other) so that
 * Order::paidamount(), CustomerCalculateTrait, ManageCustomerController, the
 * supplier-side code and every export keep working untouched — about a dozen
 * call sites that must not change meaning.
 *
 * The same split is applied to the purchase side, where the roles reverse: we
 * are the one withholding, so it is a liability until deposited.
 */
return new class extends Migration
{
    /** Ledger module types, continuing the existing numbering. */
    private array $moduleTypes = [
        30 => ['name' => 'VAT Deducted at Source (Receivable)', 'short_code' => 'VDSR'],
        31 => ['name' => 'AIT Deducted at Source (Receivable)', 'short_code' => 'AITR'],
        32 => ['name' => 'VAT Withheld from Supplier (Payable)', 'short_code' => 'VDSP'],
        33 => ['name' => 'AIT Withheld from Supplier (Payable)', 'short_code' => 'AITP'],
    ];

    /**
     * The four holding accounts.
     *
     * They are ordinary `accounts` rows so Account::balance() can report them
     * and the Cash Register can show them, but they sit under their own payment
     * method so they are visually separate from real bank/cash accounts.
     */
    private array $accounts = [
        'VAT Receivable (Deducted at Source)',
        'AIT Receivable (Deducted at Source)',
        'VAT Payable (Withheld from Supplier)',
        'AIT Payable (Withheld from Supplier)',
    ];

    public function up(): void
    {
        // ---- 1. the breakdown columns on both payment tables ----------------
        foreach (['order_payments', 'order_supplier_payments'] as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            Schema::table($table, function (Blueprint $t) use ($table) {
                if (! Schema::hasColumn($table, 'vat_deducted_amount')) {
                    $t->double('vat_deducted_amount')->default(0)->after('less_amount');
                }
                if (! Schema::hasColumn($table, 'ait_deducted_amount')) {
                    $t->double('ait_deducted_amount')->default(0)->after('vat_deducted_amount');
                }
                if (! Schema::hasColumn($table, 'other_less_amount')) {
                    $t->double('other_less_amount')->default(0)->after('ait_deducted_amount');
                }
                if (! Schema::hasColumn($table, 'vat_challan_no')) {
                    $t->string('vat_challan_no', 100)->nullable()->after('other_less_amount');
                }
                if (! Schema::hasColumn($table, 'ait_challan_no')) {
                    $t->string('ait_challan_no', 100)->nullable()->after('vat_challan_no');
                }
            });

            // Anything already recorded as a lump sum is, by definition, "other":
            // we cannot know retrospectively how much of it was VAT or AIT, and
            // guessing would put made-up figures on a tax return.
            DB::table($table)->whereNotNull('less_amount')->where('less_amount', '>', 0)
                ->update(['other_less_amount' => DB::raw('`less_amount`')]);
        }

        // ---- 2. the deduction register --------------------------------------
        if (! Schema::hasTable('tax_deductions')) {
            Schema::create('tax_deductions', function (Blueprint $t) {
                $t->id();

                // 'sales' = a customer withheld from us (an asset we can claim).
                // 'purchase' = we withheld from a supplier (a liability to deposit).
                $t->enum('direction', ['sales', 'purchase']);
                $t->enum('tax_type', ['VAT', 'AIT']);

                $t->string('payment_table', 40);     // order_payments | order_supplier_payments
                $t->unsignedBigInteger('payment_id');
                $t->unsignedBigInteger('document_id')->nullable();   // order / purchase id
                $t->unsignedBigInteger('party_id')->nullable();      // customer / supplier
                $t->unsignedBigInteger('account_id')->nullable();    // the holding account

                $t->double('amount')->default(0);
                $t->string('challan_no', 100)->nullable();
                $t->date('date')->nullable();
                $t->text('note')->nullable();

                $t->unsignedBigInteger('entry_id')->nullable();
                $t->enum('status', ['Pending', 'Settled', 'Inactive', 'Deleted'])->default('Settled');
                $t->timestamps();

                // The lookups this table actually gets: "everything for this
                // payment" when a payment is edited or deleted, and "this
                // period, this direction" for the filing report.
                $t->index(['payment_table', 'payment_id'], 'tax_deductions_payment_idx');
                $t->index(['direction', 'date'], 'tax_deductions_direction_date_idx');
                $t->index('account_id');
            });
        }

        // ---- 3. ledger module types -----------------------------------------
        foreach ($this->moduleTypes as $id => $type) {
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

        // ---- 4. the holding accounts ----------------------------------------
        $methodId = DB::table('payment_methods')->where('name', 'Tax at Source')->value('id');

        if (! $methodId) {
            $methodId = DB::table('payment_methods')->insertGetId([
                'name'       => 'Tax at Source',
                'status'     => 'Active',
                'entry_id'   => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        foreach ($this->accounts as $title) {
            if (DB::table('accounts')->where('title', $title)->exists()) {
                continue;
            }

            DB::table('accounts')->insert([
                'title'             => $title,
                'payment_method_id' => $methodId,
                'opening_balance'   => 0,
                'main_balance'      => 0,
                'entry_id'          => 1,
                'status'            => 'Active',
                'created_at'        => now(),
                'updated_at'        => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tax_deductions');

        foreach (['order_payments', 'order_supplier_payments'] as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            Schema::table($table, function (Blueprint $t) use ($table) {
                foreach (['vat_deducted_amount', 'ait_deducted_amount', 'other_less_amount',
                          'vat_challan_no', 'ait_challan_no'] as $column) {
                    if (Schema::hasColumn($table, $column)) {
                        $t->dropColumn($column);
                    }
                }
            });
        }

        foreach (array_keys($this->moduleTypes) as $id) {
            if (! DB::table('transaction_histories')->where('module_id', $id)->exists()) {
                DB::table('module_types')->where('id', $id)->delete();
            }
        }

        // The holding accounts are left alone: deleting an account that a ledger
        // row still points at would orphan it.
    }
};
