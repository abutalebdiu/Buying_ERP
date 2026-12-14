<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Logistics & shipment tracking (design 7.10).
 *
 * A booking gets its planned vessel, ETD and remarks (what the forwarder confirmed); a freight bill
 * gets a due date and remarks. The freight cost heads a forwarder, C&F agent or transporter bills
 * against are added to the cost head list (group "freight"), so a bill can be filed under them.
 */
return new class extends Migration
{
    /** Freight cost heads this module needs; only those not already there are added. */
    private array $heads = [
        ['LOG-FRT', 'Ocean / air freight', 'সমুদ্র / বিমান ভাড়া', 61],
        ['LOG-CNF', 'C&F agent charges', 'সিএন্ডএফ চার্জ', 62],
        ['LOG-PRT', 'Port & terminal charges', 'বন্দর ও টার্মিনাল চার্জ', 63],
        ['LOG-TRK', 'Inland transport (truck / covered van)', 'অভ্যন্তরীণ পরিবহন', 64],
        ['LOG-DOC', 'B/L, documentation & courier', 'বি/এল, ডকুমেন্ট ও কুরিয়ার', 65],
        ['LOG-OTH', 'Other logistics charges', 'অন্যান্য লজিস্টিক্স খরচ', 66],
    ];

    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('vessel', 191)->nullable()->after('container_qty');
            $table->date('etd')->nullable()->after('vessel');
            $table->text('remarks')->nullable()->after('etd');
        });

        Schema::table('freight_bills', function (Blueprint $table) {
            $table->date('due_on')->nullable()->after('bill_on');
            $table->text('remarks')->nullable()->after('paid_amount');
        });

        Schema::table('containers', function (Blueprint $table) {
            $table->index('container_no', 'containers_container_no_idx');
        });

        $now = now();
        foreach ($this->heads as [$code, $name, $bn, $sort]) {
            if (! DB::table('cost_heads')->where('code', $code)->exists()) {
                DB::table('cost_heads')->insert([
                    'code' => $code, 'name' => $name, 'name_bn' => $bn, 'group' => 'freight', 'sort' => $sort,
                    'status' => 'Active', 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        // Leave a head that a bill or cost sheet already uses.
        foreach ($this->heads as [$code]) {
            $id = DB::table('cost_heads')->where('code', $code)->value('id');
            if ($id && ! DB::table('freight_bills')->where('cost_head_id', $id)->exists()
                && ! DB::table('cost_sheet_items')->where('cost_head_id', $id)->exists()) {
                DB::table('cost_heads')->where('id', $id)->delete();
            }
        }

        Schema::table('containers', function (Blueprint $table) {
            $table->dropIndex('containers_container_no_idx');
        });

        Schema::table('freight_bills', function (Blueprint $table) {
            $table->dropColumn(['due_on', 'remarks']);
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['vessel', 'etd', 'remarks']);
        });
    }
};
