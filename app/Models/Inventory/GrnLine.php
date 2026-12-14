<?php

namespace App\Models\Inventory;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;

class GrnLine extends Model
{
    use Searchable, \App\Traits\InventoryDocumentLine;

    protected $table = 'grn_lines';

    protected $guarded = ['id'];

    protected $casts = [
        'qty' => 'decimal:3',
        'unit_cost' => 'decimal:4',
    ];

    public function grn()
    {
        return $this->belongsTo(\App\Models\Inventory\Grn::class, 'grn_id');
    }

    public function product()
    {
        return $this->belongsTo(\App\Models\Product\Product::class, 'product_id');
    }

    public function color()
    {
        return $this->belongsTo(\App\Models\Sample\Color::class, 'color_id');
    }

    public function purchaseDetail()
    {
        return $this->belongsTo(\App\Models\Order\PurchaseDetail::class, 'purchase_detail_id');
    }

    public function lot()
    {
        return $this->belongsTo(\App\Models\Inventory\Lot::class, 'lot_id');
    }

    public function bin()
    {
        return $this->belongsTo(\App\Models\Inventory\Bin::class, 'bin_id');
    }

    public function uom()
    {
        return $this->belongsTo(\App\Models\Setting\Uom::class, 'uom_id');
    }
}
