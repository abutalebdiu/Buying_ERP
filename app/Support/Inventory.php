<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Inventory & warehouse (design 7.8). Stock in a warehouse is the sum of its stock movements:
 * "in" adds, "out" takes away. Only a posted GRN, stock transfer or stock count writes movements,
 * and a movement is never edited: a cancelled GRN writes the opposite movement.
 *
 * This is the warehouse (physical) stock. The company's book stock and its value stay where they
 * were (purchases, sales, stock adjustments, FIFO and the journal); nothing here posts to the ledger.
 */
class Inventory
{
    public const STAGE_LABELS = ['draft' => 'Draft', 'posted' => 'Posted', 'cancelled' => 'Cancelled'];

    public const STAGE_COLORS = ['draft' => 'secondary', 'posted' => 'success', 'cancelled' => 'danger'];

    public const SOURCE_LABELS = ['grn' => 'Goods received', 'stock_transfer' => 'Stock transfer', 'stocktake' => 'Stock count'];

    public const WAREHOUSE_TYPES = [
        'office' => 'Office store', 'sample_room' => 'Sample room', 'trims' => 'Trims & accessories store',
        'fabric' => 'Fabric store', 'finished' => 'Finished goods', 'other' => 'Other',
    ];

    /** Document number prefix per table. */
    public const PREFIXES = ['grns' => 'GRN', 'stock_transfers' => 'TRF', 'stocktakes' => 'CNT'];

    public static function nextCode(string $table): string
    {
        $prefix = self::PREFIXES[$table] . '-' . now()->year . '-';
        $last = DB::table($table)->where('code', 'like', $prefix . '%')->orderByDesc('code')->value('code');
        $n = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix . str_pad((string) $n, 4, '0', STR_PAD_LEFT);
    }

    protected static function movements()
    {
        return DB::table('stock_movements')->whereNull('deleted_at');
    }

    /** Stock of one product in one warehouse, at one lot and bin exactly (null means "no lot" / "no bin"). */
    public static function balance(int $productId, int $warehouseId, ?int $lotId, ?int $binId): float
    {
        $q = self::movements()->where('product_id', $productId)->where('warehouse_id', $warehouseId);
        $lotId ? $q->where('lot_id', $lotId) : $q->whereNull('lot_id');
        $binId ? $q->where('bin_id', $binId) : $q->whereNull('bin_id');

        return round((float) $q->sum(DB::raw("case when direction = 'in' then qty else -qty end")), 3);
    }

    /** Stock of one product in one warehouse, all lots and bins together. */
    public static function onHand(int $productId, int $warehouseId): float
    {
        return round((float) self::movements()->where('product_id', $productId)->where('warehouse_id', $warehouseId)
            ->sum(DB::raw("case when direction = 'in' then qty else -qty end")), 3);
    }

    /** Quantity held for orders and not released. */
    public static function reserved(int $productId, int $warehouseId, ?int $exceptId = null): float
    {
        return round((float) DB::table('reservations')->whereNull('deleted_at')->whereNull('released_at')
            ->where('product_id', $productId)->where('warehouse_id', $warehouseId)
            ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))->sum('qty'), 3);
    }

    /** What can still be issued, moved or reserved: on hand less what is reserved. */
    public static function available(int $productId, int $warehouseId, ?int $exceptReservation = null): float
    {
        return round(self::onHand($productId, $warehouseId) - self::reserved($productId, $warehouseId, $exceptReservation), 3);
    }

    /** Average cost of everything that came in for a product (BDT), used to value transfers and counts. */
    public static function averageCost(int $productId): float
    {
        $row = self::movements()->where('product_id', $productId)->where('direction', 'in')->where('unit_cost', '>', 0)
            ->selectRaw('sum(qty * unit_cost) as v, sum(qty) as q')->first();

        return $row && (float) $row->q > 0 ? round((float) $row->v / (float) $row->q, 4) : 0.0;
    }

    /** Write movements, one row per entry. */
    public static function move(array $rows): void
    {
        $now = now();
        $by = auth('admin')->id();
        foreach ($rows as $r) {
            DB::table('stock_movements')->insert($r + [
                'color_id' => null, 'size_id' => null, 'unit_cost' => 0, 'status' => 'Active',
                'entry_id' => $by, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    /** Quantity already received against a purchase line or a material booking in GRNs that are not cancelled. */
    public static function received(string $column, int $id, ?int $exceptLineId = null): float
    {
        $q = DB::table('grn_lines')->join('grns', 'grns.id', '=', 'grn_lines.grn_id')
            ->whereNull('grns.deleted_at')->where('grns.stage', '!=', 'cancelled')
            ->when($exceptLineId, fn ($q) => $q->where('grn_lines.id', '!=', $exceptLineId));
        $column === 'purchase_detail_id'
            ? $q->where('grn_lines.purchase_detail_id', $id)
            : $q->where('grns.material_booking_id', $id);

        return round((float) $q->sum('grn_lines.qty'), 3);
    }

    /** Value of a GRN in BDT: qty x unit cost of its lines. */
    public static function grnValue(?int $grnId): float
    {
        return $grnId ? round((float) DB::table('grn_lines')->where('grn_id', $grnId)->sum(DB::raw('qty * unit_cost')), 2) : 0.0;
    }

    /** A bill may differ from the GRN value by this much (BDT) and still match; setting inventory.match_tolerance, 1 if not set. */
    public static function matchTolerance(): float
    {
        $v = DB::table('settings')->whereNull('deleted_at')->where('key', 'inventory.match_tolerance')->value('value');

        return is_numeric($v) && $v >= 0 ? (float) $v : 1.0;
    }

    public static function purchaseLineLabel(?int $id): string
    {
        if (! $id) {
            return '';
        }
        $r = DB::table('purchase_details')->join('purchses', 'purchses.id', '=', 'purchase_details.purchase_id')
            ->leftJoin('products', 'products.id', '=', 'purchase_details.product_id')
            ->where('purchase_details.id', $id)->first(['purchses.pid', 'purchses.id as purchase_id', 'products.name', 'purchase_details.qty']);

        return $r ? trim(($r->pid ?: 'Purchase #' . $r->purchase_id) . ' - ' . $r->name . ' (' . self::qty($r->qty) . ')') : '';
    }

    public static function qty($v): string
    {
        return rtrim(rtrim(number_format((float) $v, 3, '.', ','), '0'), '.');
    }

    public static function lotLabel(?int $id): string
    {
        return $id ? (string) DB::table('lots')->where('id', $id)->value('code') : '';
    }

    public static function binLabel(?int $id): string
    {
        return $id ? (string) DB::table('bins')->where('id', $id)->value('code') : '';
    }

    public static function stageBadge(?string $stage): string
    {
        $stage = $stage ?: 'draft';

        return '<span class="badge bg-' . (self::STAGE_COLORS[$stage] ?? 'secondary') . '">' . e(__(self::STAGE_LABELS[$stage] ?? $stage)) . '</span>';
    }

    /* ------------------------------------------------------------------ */
    /*  Posting                                                             */
    /* ------------------------------------------------------------------ */

    protected static function fail(string $message): never
    {
        throw ValidationException::withMessages(['stage' => $message]);
    }

    /** Post a draft GRN: each line goes into stock at its warehouse, lot and bin. */
    public static function postGrn(int $grnId): void
    {
        DB::transaction(function () use ($grnId) {
            $grn = DB::table('grns')->lockForUpdate()->find($grnId);
            if (($grn->stage ?? 'draft') !== 'draft') {
                self::fail(__('Only a draft GRN is posted.'));
            }
            $lines = DB::table('grn_lines')->where('grn_id', $grnId)->get();
            if ($lines->isEmpty()) {
                self::fail(__('Add at least one line before posting.'));
            }
            foreach ($lines as $l) {
                // Re-check against the purchase or booking: another GRN may have been posted since.
                if ($l->purchase_detail_id) {
                    $ordered = (float) DB::table('purchase_details')->where('id', $l->purchase_detail_id)->value('qty');
                    if (self::received('purchase_detail_id', $l->purchase_detail_id) > $ordered + 0.0005) {
                        self::fail(__('More than the purchase line is now received. Check the lines.'));
                    }
                }
            }
            if ($grn->material_booking_id) {
                $booked = (float) DB::table('material_bookings')->where('id', $grn->material_booking_id)->value('qty');
                if (self::received('material_booking_id', $grn->material_booking_id) > $booked + 0.0005) {
                    self::fail(__('More than the material booking is now received. Check the lines.'));
                }
            }
            self::move($lines->map(fn ($l) => [
                'product_id' => $l->product_id, 'warehouse_id' => $grn->warehouse_id, 'bin_id' => $l->bin_id, 'lot_id' => $l->lot_id,
                'color_id' => $l->color_id, 'direction' => 'in', 'qty' => $l->qty, 'unit_cost' => $l->unit_cost,
                'source_type' => 'grn', 'source_id' => $grnId, 'moved_on' => $grn->received_on,
            ])->all());
            DB::table('grns')->where('id', $grnId)->update(['stage' => 'posted', 'posted_by' => auth('admin')->id(), 'posted_at' => now(), 'updated_at' => now()]);
        });
    }

    /** Cancel a posted GRN: its goods leave stock again, if they are still there and not reserved. */
    public static function cancelGrn(int $grnId, string $reason): void
    {
        DB::transaction(function () use ($grnId, $reason) {
            $grn = DB::table('grns')->lockForUpdate()->find($grnId);
            if (($grn->stage ?? 'draft') !== 'posted') {
                self::fail(__('Only a posted GRN is cancelled. A draft is simply deleted.'));
            }
            if (DB::table('invoice_matches')->whereNull('deleted_at')->where('grn_id', $grnId)->exists()) {
                self::fail(__('This GRN is matched to a supplier bill. Remove the match first.'));
            }
            $lines = DB::table('grn_lines')->where('grn_id', $grnId)->get();
            $need = [];
            $byProduct = [];
            foreach ($lines as $l) {
                $key = $l->product_id . '|' . $l->lot_id . '|' . $l->bin_id;
                $need[$key] = ($need[$key] ?? 0) + (float) $l->qty;
                $byProduct[$l->product_id ?? ''] = ($byProduct[$l->product_id ?? ''] ?? 0) + (float) $l->qty;
            }
            foreach ($need as $key => $qty) {
                [$p, $lot, $bin] = explode('|', $key);
                if (self::balance((int) $p, $grn->warehouse_id, $lot ? (int) $lot : null, $bin ? (int) $bin : null) + 0.0005 < $qty) {
                    self::fail(__('Some of these goods have already moved out of :place. Cancel is not possible.', ['place' => __('this warehouse')]));
                }
            }
            foreach ($byProduct as $p => $qty) {
                if (self::available((int) $p, $grn->warehouse_id) + 0.0005 < $qty) {
                    self::fail(__('Some of these goods are reserved for an order. Release the reservation first.'));
                }
            }
            self::move($lines->map(fn ($l) => [
                'product_id' => $l->product_id, 'warehouse_id' => $grn->warehouse_id, 'bin_id' => $l->bin_id, 'lot_id' => $l->lot_id,
                'color_id' => $l->color_id, 'direction' => 'out', 'qty' => $l->qty, 'unit_cost' => $l->unit_cost,
                'source_type' => 'grn', 'source_id' => $grnId, 'moved_on' => now()->toDateString(),
            ])->all());
            DB::table('grns')->where('id', $grnId)->update(['stage' => 'cancelled', 'cancel_reason' => $reason, 'edit_id' => auth('admin')->id(), 'updated_at' => now()]);
        });
    }

    /** Post a draft transfer: out of the first warehouse, into the second. */
    public static function postTransfer(int $id): void
    {
        DB::transaction(function () use ($id) {
            $t = DB::table('stock_transfers')->lockForUpdate()->find($id);
            if (($t->stage ?? 'draft') !== 'draft') {
                self::fail(__('Only a draft transfer is posted.'));
            }
            $lines = DB::table('stock_transfer_lines')->where('stock_transfer_id', $id)->get();
            if ($lines->isEmpty()) {
                self::fail(__('Add at least one line before posting.'));
            }
            $need = [];
            $byProduct = [];
            foreach ($lines as $l) {
                $key = $l->product_id . '|' . $l->lot_id . '|' . $l->bin_id;
                $need[$key] = ($need[$key] ?? 0) + (float) $l->qty;
                $byProduct[$l->product_id ?? ''] = ($byProduct[$l->product_id ?? ''] ?? 0) + (float) $l->qty;
            }
            foreach ($need as $key => $qty) {
                [$p, $lot, $bin] = explode('|', $key);
                $have = self::balance((int) $p, $t->from_warehouse_id, $lot ? (int) $lot : null, $bin ? (int) $bin : null);
                if ($have + 0.0005 < $qty) {
                    $name = DB::table('products')->where('id', $p)->value('name');
                    self::fail(__(':product: only :have in stock at that lot and bin, the transfer moves :qty.', ['product' => $name, 'have' => self::qty($have), 'qty' => self::qty($qty)]));
                }
            }
            foreach ($byProduct as $p => $qty) {
                if (self::available((int) $p, $t->from_warehouse_id) + 0.0005 < $qty) {
                    $name = DB::table('products')->where('id', $p)->value('name');
                    self::fail(__(':product: part of the stock is reserved for orders, only :have is free.', ['product' => $name, 'have' => self::qty(self::available((int) $p, $t->from_warehouse_id))]));
                }
            }
            $rows = [];
            foreach ($lines as $l) {
                $cost = self::averageCost((int) $l->product_id);
                $base = ['product_id' => $l->product_id, 'lot_id' => $l->lot_id, 'qty' => $l->qty, 'unit_cost' => $cost, 'source_type' => 'stock_transfer', 'source_id' => $id, 'moved_on' => $t->transfer_on];
                $rows[] = $base + ['warehouse_id' => $t->from_warehouse_id, 'bin_id' => $l->bin_id, 'direction' => 'out'];
                $rows[] = $base + ['warehouse_id' => $t->to_warehouse_id, 'bin_id' => $l->to_bin_id, 'direction' => 'in'];
            }
            self::move($rows);
            DB::table('stock_transfers')->where('id', $id)->update(['stage' => 'posted', 'posted_by' => auth('admin')->id(), 'posted_at' => now(), 'updated_at' => now()]);
        });
    }

    /** Fill a draft count with every product, lot and bin the system holds in that warehouse. */
    public static function fillStocktake(int $id): int
    {
        return DB::transaction(function () use ($id) {
            $s = DB::table('stocktakes')->lockForUpdate()->find($id);
            if (($s->stage ?? 'draft') !== 'draft') {
                self::fail(__('Only a draft count is filled.'));
            }
            $have = DB::table('stocktake_lines')->where('stocktake_id', $id)->get()
                ->map(fn ($l) => $l->product_id . '|' . $l->lot_id . '|' . $l->bin_id)->flip();
            $rows = self::movements()->where('warehouse_id', $s->warehouse_id)
                ->groupBy('product_id', 'lot_id', 'bin_id')
                ->selectRaw("product_id, lot_id, bin_id, sum(case when direction = 'in' then qty else -qty end) as q")
                ->havingRaw('q <> 0')->get();
            $added = 0;
            foreach ($rows as $r) {
                if (isset($have[$r->product_id . '|' . $r->lot_id . '|' . $r->bin_id])) {
                    continue;
                }
                DB::table('stocktake_lines')->insert([
                    'stocktake_id' => $id, 'product_id' => $r->product_id, 'lot_id' => $r->lot_id, 'bin_id' => $r->bin_id,
                    'system_qty' => round((float) $r->q, 3), 'counted_qty' => null, 'difference' => null,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                $added++;
            }

            return $added;
        });
    }

    /**
     * Post a count. Another user than the one who made it posts it (the person who counts does not
     * also approve the adjustment). Each line's system qty is read again now, so stock that moved
     * since the count is not adjusted twice; the difference goes in or out.
     */
    public static function postStocktake(int $id): array
    {
        return DB::transaction(function () use ($id) {
            $s = DB::table('stocktakes')->lockForUpdate()->find($id);
            if (($s->stage ?? 'draft') !== 'draft') {
                self::fail(__('Only a draft count is posted.'));
            }
            if ((int) $s->entry_id === (int) auth('admin')->id()) {
                self::fail(__('You made this count, so another user posts it.'));
            }
            $lines = DB::table('stocktake_lines')->where('stocktake_id', $id)->get();
            if ($lines->isEmpty()) {
                self::fail(__('Add or fill the lines before posting.'));
            }
            if ($lines->whereNull('counted_qty')->isNotEmpty()) {
                self::fail(__(':n lines have no counted qty yet.', ['n' => $lines->whereNull('counted_qty')->count()]));
            }
            $rows = [];
            $plus = $minus = 0;
            foreach ($lines as $l) {
                $system = self::balance((int) $l->product_id, $s->warehouse_id, $l->lot_id, $l->bin_id);
                $diff = round((float) $l->counted_qty - $system, 3);
                DB::table('stocktake_lines')->where('id', $l->id)->update(['system_qty' => $system, 'difference' => $diff, 'updated_at' => now()]);
                if (abs($diff) < 0.0005) {
                    continue;
                }
                $diff > 0 ? $plus++ : $minus++;
                $rows[] = [
                    'product_id' => $l->product_id, 'warehouse_id' => $s->warehouse_id, 'lot_id' => $l->lot_id, 'bin_id' => $l->bin_id,
                    'direction' => $diff > 0 ? 'in' : 'out', 'qty' => abs($diff), 'unit_cost' => self::averageCost((int) $l->product_id),
                    'source_type' => 'stocktake', 'source_id' => $id, 'moved_on' => $s->counted_on,
                ];
            }
            self::move($rows);
            DB::table('stocktakes')->where('id', $id)->update(['stage' => 'posted', 'posted_by' => auth('admin')->id(), 'posted_at' => now(), 'updated_at' => now()]);

            return [$plus, $minus];
        });
    }
}
