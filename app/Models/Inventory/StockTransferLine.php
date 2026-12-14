<?php

namespace App\Models\Inventory;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;

class StockTransferLine extends Model
{
    use Searchable, \App\Traits\InventoryDocumentLine;

    protected $table = 'stock_transfer_lines';

    protected $guarded = ['id'];

    protected $casts = [
        'qty' => 'decimal:3',
    ];

    public function stockTransfer()
    {
        return $this->belongsTo(\App\Models\Inventory\StockTransfer::class, 'stock_transfer_id');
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

    public function toBin()
    {
        return $this->belongsTo(\App\Models\Inventory\Bin::class, 'to_bin_id');
    }
}
