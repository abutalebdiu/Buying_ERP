<?php

namespace App\Traits;

use App\Support\Inventory;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * A line of a GRN, transfer or count changes only while its document is a draft. A GRN line takes
 * its unit and cost from the purchase line when they are left blank; a count line works out the
 * system qty and the difference itself.
 */
trait InventoryDocumentLine
{
    protected static array $lineParents = [
        'grn_lines' => ['grns', 'grn_id'],
        'stock_transfer_lines' => ['stock_transfers', 'stock_transfer_id'],
        'stocktake_lines' => ['stocktakes', 'stocktake_id'],
    ];

    public static function bootInventoryDocumentLine(): void
    {
        $guard = function ($line) {
            [$table, $key] = static::$lineParents[$line->getTable()];
            $stage = DB::table($table)->where('id', $line->{$key} ?: $line->getOriginal($key))->value('stage') ?: 'draft';
            if ($stage !== 'draft') {
                throw ValidationException::withMessages([$key => __('This document is posted or cancelled, so its lines are fixed.')]);
            }
        };

        static::saving(function ($line) use ($guard) {
            $guard($line);
            if ($line->getTable() === 'grn_lines') {
                if ($line->purchase_detail_id) {
                    $d = DB::table('purchase_details')->join('purchses', 'purchses.id', '=', 'purchase_details.purchase_id')
                        ->where('purchase_details.id', $line->purchase_detail_id)
                        ->first(['purchase_details.price', 'purchase_details.uom_id', 'purchase_details.color_id', 'purchses.exchange_rate']);
                    if ($d) {
                        $line->uom_id = $line->uom_id ?: $d->uom_id;
                        $line->color_id = $line->color_id ?: $d->color_id;
                        if (! (float) $line->unit_cost) {
                            $line->unit_cost = round((float) $d->price * (float) ($d->exchange_rate ?: 1), 4);
                        }
                    }
                }
                // Against a material booking (direct export): the booked price in BDT.
                $bookingId = DB::table('grns')->where('id', $line->grn_id)->value('material_booking_id');
                if (! $line->purchase_detail_id && $bookingId) {
                    $b = DB::table('material_bookings')->where('id', $bookingId)->first(['price', 'uom_id', 'exchange_rate']);
                    if ($b) {
                        $line->uom_id = $line->uom_id ?: $b->uom_id;
                        if (! (float) $line->unit_cost) {
                            $line->unit_cost = round((float) $b->price * (float) ($b->exchange_rate ?: 1), 4);
                        }
                    }
                }
                $line->uom_id = $line->uom_id ?: DB::table('products')->where('id', $line->product_id)->value('uom_id');
                $line->unit_cost = $line->unit_cost ?: 0;
            }
            if ($line->getTable() === 'stocktake_lines') {
                $warehouse = (int) DB::table('stocktakes')->where('id', $line->stocktake_id)->value('warehouse_id');
                $line->system_qty = Inventory::balance((int) $line->product_id, $warehouse, $line->lot_id ?: null, $line->bin_id ?: null);
                $line->difference = $line->counted_qty === null || $line->counted_qty === '' ? null : round((float) $line->counted_qty - (float) $line->system_qty, 3);
            }
        });

        static::deleting($guard);
    }
}
