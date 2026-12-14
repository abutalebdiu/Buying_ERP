<?php

namespace App\Models\Costing;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;

class CostSheetItem extends Model
{
    use Searchable;

    protected $table = 'cost_sheet_items';

    protected $guarded = ['id'];

    protected $casts = [
        'consumption' => 'decimal:3',
        'unit_price' => 'decimal:4',
        'amount' => 'decimal:4',
    ];

    public function costSheet()
    {
        return $this->belongsTo(\App\Models\Costing\CostSheet::class, 'cost_sheet_id');
    }

    public function costHead()
    {
        return $this->belongsTo(\App\Models\Costing\CostHead::class, 'cost_head_id');
    }

    public function product()
    {
        return $this->belongsTo(\App\Models\Product\Product::class, 'product_id');
    }
}
