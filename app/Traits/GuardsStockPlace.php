<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** A bin or lot that stock has moved through is kept: deleting it would lose where goods are. */
trait GuardsStockPlace
{
    public static function bootGuardsStockPlace(): void
    {
        static::deleting(function ($place) {
            $column = $place->getTable() === 'bins' ? 'bin_id' : 'lot_id';
            if (DB::table('stock_movements')->whereNull('deleted_at')->where($column, $place->id)->exists()) {
                throw ValidationException::withMessages([$column => __('Stock has moved through this :what, so it is kept. Set it Inactive instead.', ['what' => $column === 'bin_id' ? __('bin') : __('lot')])]);
            }
        });
    }
}
