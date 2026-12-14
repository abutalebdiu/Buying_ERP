<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Finance and accounting for the export side (design 7.13, plan steps S47–S49, D04–D08).
 *
 * The tables come from batch B9 (posting rules, month locks, revaluations, tax rates, statement lines, post costing).
 * This adds the bank account for money paid outside export money (factory, freight, a factory's claim payment),
 * the date a freight bill was paid, the figures behind a revaluation, remarks, and the finance settings. It then
 * adds the buying-house ledgers to the chart and writes the default posting rules (App\Support\Finance::install).
 */
return new class extends Migration
{
    private array $settings = [
        // D04/D05: export orders earn through final commercial invoices and commission, not through the order itself.
        ['finance.order_sales', 'export', 'string'],
        // Month-end revaluation of foreign currency balances (IAS 21) is offered on the Finance Desk.
        ['finance.fx_revaluation', 'on', 'string'],
        // Bank statement lines match a journal line of the same amount within this many days.
        ['finance.match_days', '5', 'number'],
    ];

    public function up(): void
    {
        Schema::table('fx_revaluations', function (Blueprint $t) {
            $t->decimal('fc_balance', 20, 4)->nullable()->after('ledger_account_id');
            $t->decimal('book_balance', 20, 2)->nullable()->after('fc_balance');
            $t->decimal('revalued_balance', 20, 2)->nullable()->after('book_balance');
            $t->text('remarks')->nullable()->after('journal_entry_id');
        });
        Schema::table('factory_payables', function (Blueprint $t) {
            $t->foreignId('account_id')->nullable()->after('paid_on')->constrained('accounts')->nullOnDelete();
        });
        Schema::table('freight_bills', function (Blueprint $t) {
            $t->date('paid_on')->nullable()->after('paid_amount');
            $t->foreignId('account_id')->nullable()->after('paid_on')->constrained('accounts')->nullOnDelete();
        });
        Schema::table('factory_recoveries', function (Blueprint $t) {
            $t->foreignId('account_id')->nullable()->after('recovered_on')->constrained('accounts')->nullOnDelete();
        });
        Schema::table('period_locks', function (Blueprint $t) {
            $t->text('remarks')->nullable()->after('locked_by');
        });
        Schema::table('post_costings', function (Blueprint $t) {
            $t->text('remarks')->nullable()->after('base_amount');
        });
        Schema::table('posting_rules', function (Blueprint $t) {
            $t->string('event', 40)->change();
        });

        foreach ($this->settings as [$key, $value, $type]) {
            if (! DB::table('settings')->where('key', $key)->exists()) {
                DB::table('settings')->insert(['key' => $key, 'group' => 'finance', 'value' => $value, 'type' => $type, 'created_at' => now(), 'updated_at' => now()]);
            }
        }

        \App\Support\Finance::install();
    }

    public function down(): void
    {
        DB::table('settings')->whereIn('key', array_column($this->settings, 0))->delete();
        Schema::table('post_costings', fn (Blueprint $t) => $t->dropColumn('remarks'));
        Schema::table('period_locks', fn (Blueprint $t) => $t->dropColumn('remarks'));
        Schema::table('factory_recoveries', fn (Blueprint $t) => $t->dropConstrainedForeignId('account_id'));
        Schema::table('freight_bills', function (Blueprint $t) {
            $t->dropConstrainedForeignId('account_id');
            $t->dropColumn('paid_on');
        });
        Schema::table('factory_payables', fn (Blueprint $t) => $t->dropConstrainedForeignId('account_id'));
        Schema::table('fx_revaluations', fn (Blueprint $t) => $t->dropColumn(['fc_balance', 'book_balance', 'revalued_balance', 'remarks']));
        // The ledgers and rules stay: entries may already use them.
    }
};
