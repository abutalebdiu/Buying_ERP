<?php

namespace App\Models\Inventory;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;

class StocktakeLine extends Model
{
    use Searchable, \App\Traits\InventoryDocumentLine;

    protected $table = 'stocktake_lines';

    protected $guarded = ['id'];

    protected $casts = [
        'system_qty' => 'decimal:3',
        'counted_qty' => 'decimal:3',
        'difference' => 'decimal:3',
    ];

    public function stocktake()
    {
        return $this->belongsTo(\App\Models\Inventory\Stocktake::class, 'stocktake_id');
    }

    public function product()
    {
        return $this->belongsTo(\App\Models\Product\Product::class, 'product_id');
    }

    public function lot()
    {
        return $this->belongsTo(\App\Models\Inventory\Lot::class, 'lot_id');
    }

    public function bin()
    {
        return $this->belongsTo(\App\Models\Inventory\Bin::class, 'bin_id');
    }
}
