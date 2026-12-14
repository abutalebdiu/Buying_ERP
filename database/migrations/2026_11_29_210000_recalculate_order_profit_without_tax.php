<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Stored sale profit no longer includes VAT or AIT. Re-derives the one column
 * for existing orders; nothing else on them is touched.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('orders', 'profit') || !Schema::hasTable('order_returns')) {
            return;
        }

        DB::table('orders')->orderBy('id')->chunkById(200, function ($orders) {
            $returns = DB::table('order_returns')
                ->whereIn('order_id', $orders->pluck('id'))
                ->whereNull('deleted_at')
                ->get(['order_id', 'totalamount', 'vat_amount', 'ait_amount', 'purchase_total'])
                ->groupBy('order_id');

            foreach ($orders as $order) {
                $mine = $returns->get($order->id, collect());
                $net  = $order->totalamount - $mine->sum('totalamount');
                $tax  = $order->vat_amount + $order->ait_amount - $mine->sum('vat_amount') - $mine->sum('ait_amount');
                $cost = $order->purchase_amount - $mine->sum('purchase_total');

                DB::table('orders')->where('id', $order->id)->update(['profit' => round($net - $tax - $cost, 2)]);
            }
        });
    }

    public function down(): void
    {
        // The old figure was net minus cost, tax included.
        if (Schema::hasColumn('orders', 'profit')) {
            DB::table('orders')->update(['profit' => DB::raw('COALESCE(net_amount, totalamount) - (COALESCE(purchase_amount, 0) - COALESCE(return_purchase_amount, 0))')]);
        }
    }
};
