<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Inventory & warehouse (design 7.8): a GRN, a transfer and a stock count each move from draft to
 * posted (or cancelled); only a posted document writes stock movements. A count line says which
 * lot and bin it counted, a transfer line which bin it leaves and which it goes to.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['grns', 'stock_transfers', 'stocktakes'] as $t) {
            Schema::table($t, function (Blueprint $table) use ($t) {
                $table->string('stage', 30)->default('draft')->after('status');
                $table->text('remarks')->nullable()->after('stage');
                $table->unsignedBigInteger('posted_by')->nullable()->after('remarks');
                $table->timestamp('posted_at')->nullable()->after('posted_by');
                $table->index('stage', $t . '_stage_index');
            });
        }

        Schema::table('grns', function (Blueprint $table) {
            $table->string('challan_no', 60)->nullable()->after('received_on');
            $table->text('cancel_reason')->nullable()->after('posted_at');
        });

        Schema::table('grn_lines', function (Blueprint $table) {
            $table->unsignedBigInteger('color_id')->nullable()->after('product_id');
        });

        Schema::table('stock_transfer_lines', function (Blueprint $table) {
            $table->unsignedBigInteger('bin_id')->nullable()->after('lot_id');
            $table->unsignedBigInteger('to_bin_id')->nullable()->after('bin_id');
        });

        Schema::table('stocktake_lines', function (Blueprint $table) {
            $table->unsignedBigInteger('lot_id')->nullable()->after('product_id');
            $table->unsignedBigInteger('bin_id')->nullable()->after('lot_id');
            $table->decimal('counted_qty', 18, 3)->nullable()->change();
            $table->decimal('difference', 18, 3)->nullable()->default(null)->change();
        });

        Schema::table('reservations', function (Blueprint $table) {
            $table->text('remarks')->nullable()->after('qty');
            $table->unsignedBigInteger('released_by')->nullable()->after('released_at');
        });

        // Keys on the new columns, so a line never points at a colour, bin, lot or user that is gone.
        Schema::table('grn_lines', fn (Blueprint $table) => $table->foreign('color_id', 'grn_lines_color_id_fk')->references('id')->on('colors'));
        Schema::table('stock_transfer_lines', function (Blueprint $table) {
            $table->foreign('bin_id', 'stock_transfer_lines_bin_id_fk')->references('id')->on('bins');
            $table->foreign('to_bin_id', 'stock_transfer_lines_to_bin_id_fk')->references('id')->on('bins');
        });
        Schema::table('stocktake_lines', function (Blueprint $table) {
            $table->foreign('lot_id', 'stocktake_lines_lot_id_fk')->references('id')->on('lots');
            $table->foreign('bin_id', 'stocktake_lines_bin_id_fk')->references('id')->on('bins');
        });
        foreach (['grns', 'stock_transfers', 'stocktakes'] as $t) {
            Schema::table($t, fn (Blueprint $table) => $table->foreign('posted_by', $t . '_posted_by_fk')->references('id')->on('admins'));
        }
        Schema::table('reservations', fn (Blueprint $table) => $table->foreign('released_by', 'reservations_released_by_fk')->references('id')->on('admins'));

        Schema::table('invoice_matches', function (Blueprint $table) {
            $table->date('bill_on')->nullable()->after('bill_no');
            $table->decimal('grn_value', 20, 4)->default(0)->after('bill_amount');
            $table->text('remarks')->nullable()->after('difference');
        });
    }

    public function down(): void
    {
        Schema::table('reservations', fn (Blueprint $table) => $table->dropForeign('reservations_released_by_fk'));
        foreach (['grns', 'stock_transfers', 'stocktakes'] as $t) {
            Schema::table($t, fn (Blueprint $table) => $table->dropForeign($t . '_posted_by_fk'));
        }
        Schema::table('stocktake_lines', function (Blueprint $table) {
            $table->dropForeign('stocktake_lines_lot_id_fk');
            $table->dropForeign('stocktake_lines_bin_id_fk');
        });
        Schema::table('stock_transfer_lines', function (Blueprint $table) {
            $table->dropForeign('stock_transfer_lines_bin_id_fk');
            $table->dropForeign('stock_transfer_lines_to_bin_id_fk');
        });
        Schema::table('grn_lines', fn (Blueprint $table) => $table->dropForeign('grn_lines_color_id_fk'));
        Schema::table('invoice_matches', fn (Blueprint $table) => $table->dropColumn(['bill_on', 'grn_value', 'remarks']));

        Schema::table('reservations', fn (Blueprint $table) => $table->dropColumn(['remarks', 'released_by']));

        \Illuminate\Support\Facades\DB::table('stocktake_lines')->whereNull('counted_qty')->update(['counted_qty' => 0]);
        \Illuminate\Support\Facades\DB::table('stocktake_lines')->whereNull('difference')->update(['difference' => 0]);
        Schema::table('stocktake_lines', function (Blueprint $table) {
            $table->dropColumn(['lot_id', 'bin_id']);
            $table->decimal('counted_qty', 18, 3)->nullable(false)->change();
            $table->decimal('difference', 18, 3)->nullable(false)->default(0)->change();
        });

        Schema::table('stock_transfer_lines', fn (Blueprint $table) => $table->dropColumn(['bin_id', 'to_bin_id']));
        Schema::table('grn_lines', fn (Blueprint $table) => $table->dropColumn('color_id'));
        Schema::table('grns', fn (Blueprint $table) => $table->dropColumn(['challan_no', 'cancel_reason']));

        foreach (['grns', 'stock_transfers', 'stocktakes'] as $t) {
            Schema::table($t, function (Blueprint $table) use ($t) {
                $table->dropIndex($t . '_stage_index');
                $table->dropColumn(['stage', 'remarks', 'posted_by', 'posted_at']);
            });
        }
    }
};
