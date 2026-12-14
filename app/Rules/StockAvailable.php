<?php

namespace App\Rules;

use App\Support\Inventory;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/**
 * Stock that leaves or is held must be there. For a transfer line: at that lot and bin of the source
 * warehouse, less the other lines of the same transfer, and not eating into reservations.
 * For a reservation: free stock of the product in the warehouse (on hand less other reservations).
 */
class StockAvailable implements ValidationRule
{
    public function __construct(
        private string $for,
        private mixed $productId,
        private mixed $warehouseId,
        private mixed $lotId = null,
        private mixed $binId = null,
        private mixed $docId = null,
        private mixed $exceptId = null,
    ) {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_numeric($value) || ! is_numeric($this->productId) || ! is_numeric($this->warehouseId)) {
            return;
        }
        $except = is_object($this->exceptId) ? $this->exceptId->id : $this->exceptId;
        $p = (int) $this->productId;
        $w = (int) $this->warehouseId;

        if ($this->for === 'reservation') {
            $free = Inventory::available($p, $w, $except ? (int) $except : null);
            if ((float) $value > $free + 0.0005) {
                $fail(__('Only :free is free in this warehouse (on hand less other reservations).', ['free' => Inventory::qty(max(0, $free))]));
            }

            return;
        }

        $lot = is_numeric($this->lotId) ? (int) $this->lotId : null;
        $bin = is_numeric($this->binId) ? (int) $this->binId : null;
        $others = DB::table('stock_transfer_lines')->where('stock_transfer_id', $this->docId)->where('product_id', $p)
            ->when($except, fn ($q) => $q->where('id', '!=', $except));
        $sameKey = (clone $others);
        $lot ? $sameKey->where('lot_id', $lot) : $sameKey->whereNull('lot_id');
        $bin ? $sameKey->where('bin_id', $bin) : $sameKey->whereNull('bin_id');

        $here = Inventory::balance($p, $w, $lot, $bin) - (float) $sameKey->sum('qty');
        if ((float) $value > $here + 0.0005) {
            $fail(__('Only :have is in stock at this lot and bin of the source warehouse.', ['have' => Inventory::qty(max(0, $here))]));

            return;
        }
        $free = Inventory::available($p, $w) - (float) $others->sum('qty');
        if ((float) $value > $free + 0.0005) {
            $fail(__('Part of this stock is reserved for orders; only :free can move.', ['free' => Inventory::qty(max(0, $free))]));
        }
    }
}
