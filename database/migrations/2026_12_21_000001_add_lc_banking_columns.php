<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * LC & banking (design 7.11, Decisions Master D08).
 *
 * The nine tables come from batch B8. This adds what the rules need: the parts of an export LC that
 * are not net FOB (freight, insurance, commission) for the back-to-back limit, when an amendment was
 * accepted (UCP 600 art. 10), the kind of each discrepancy and whether the system found it, the
 * supplier's bill on a BTB acceptance, remarks, and the banking settings with their defaults.
 */
return new class extends Migration
{
    private array $settings = [
        // Bangladesh Bank: only bonded export-oriented units open back-to-back LCs. Off until the company confirms its licence.
        ['lc.bonded_exporter', '0', 'boolean'],
        // Back-to-back LC limit as a percent of the master LC's net FOB (value-addition rule; agree it with the bank).
        ['lc.btb_max_pct', '75', 'number'],
        // Longest usance for a back-to-back LC (Bangladesh Bank: up to 270 days or the cash conversion cycle).
        ['lc.btb_max_usance_days', '270', 'number'],
        // Days after shipment to present documents when the LC names none (UCP 600 art. 14 c).
        ['lc.presentation_days', '21', 'number'],
        // Warn this many days before an LC expires or a bill falls due.
        ['lc.warn_days', '15', 'number'],
    ];

    public function up(): void
    {
        Schema::table('lcs', function (Blueprint $t) {
            $t->decimal('freight_amount', 20, 4)->default(0)->after('amount');
            $t->decimal('insurance_amount', 20, 4)->default(0)->after('freight_amount');
            $t->decimal('commission_amount', 20, 4)->default(0)->after('insurance_amount');
            $t->text('remarks')->nullable()->after('usance_days');
            // UCP 600: partial shipment (art. 31 a) and transhipment (art. 20 c) are allowed unless the LC says not.
            $t->boolean('partial_allowed')->default(true)->change();
            $t->boolean('transship_allowed')->default(true)->change();
        });
        Schema::table('lc_amendments', function (Blueprint $t) {
            $t->date('accepted_on')->nullable()->after('changes');
        });
        Schema::table('btb_lcs', function (Blueprint $t) {
            $t->text('remarks')->nullable()->after('usance_days');
        });
        Schema::table('btb_acceptances', function (Blueprint $t) {
            $t->string('bill_no', 191)->nullable()->after('btb_lc_id');
            $t->text('remarks')->nullable()->after('paid_on');
        });
        Schema::table('lc_document_submissions', function (Blueprint $t) {
            $t->text('remarks')->nullable()->after('maturity_on');
        });
        Schema::table('discrepancies', function (Blueprint $t) {
            $t->string('kind', 30)->nullable()->after('lc_document_submission_id');
            $t->boolean('is_auto')->default(false)->after('kind');
        });
        Schema::table('bank_facilities', function (Blueprint $t) {
            $t->text('remarks')->nullable()->after('valid_until');
        });
        Schema::table('export_loans', function (Blueprint $t) {
            $t->text('remarks')->nullable()->after('adjusted_amount');
        });

        foreach ($this->settings as [$key, $value, $type]) {
            if (! DB::table('settings')->where('key', $key)->exists()) {
                DB::table('settings')->insert(['key' => $key, 'group' => 'lc', 'value' => $value, 'type' => $type, 'status' => 'Active', 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        DB::table('settings')->whereIn('key', array_column($this->settings, 0))->delete();
        Schema::table('export_loans', fn (Blueprint $t) => $t->dropColumn('remarks'));
        Schema::table('bank_facilities', fn (Blueprint $t) => $t->dropColumn('remarks'));
        Schema::table('discrepancies', fn (Blueprint $t) => $t->dropColumn(['kind', 'is_auto']));
        Schema::table('lc_document_submissions', fn (Blueprint $t) => $t->dropColumn('remarks'));
        Schema::table('btb_acceptances', fn (Blueprint $t) => $t->dropColumn(['bill_no', 'remarks']));
        Schema::table('btb_lcs', fn (Blueprint $t) => $t->dropColumn('remarks'));
        Schema::table('lc_amendments', fn (Blueprint $t) => $t->dropColumn('accepted_on'));
        Schema::table('lcs', function (Blueprint $t) {
            $t->boolean('partial_allowed')->default(false)->change();
            $t->boolean('transship_allowed')->default(false)->change();
            $t->dropColumn(['freight_amount', 'insurance_amount', 'commission_amount', 'remarks']);
        });
    }
};
