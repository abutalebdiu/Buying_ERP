<?php

namespace App\Models\Sample;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;

class BomItem extends Model
{
    use Searchable;

    protected $table = 'bom_items';

    protected $guarded = ['id'];

    protected $casts = [
        'consumption' => 'decimal:3',
        'wastage_pct' => 'decimal:4',
    ];

    public function bom()
    {
        return $this->belongsTo(\App\Models\Sample\Bom::class, 'bom_id');
    }

    public function product()
    {
        return $this->belongsTo(\App\Models\Product\Product::class, 'product_id');
    }

    public function color()
    {
        return $this->belongsTo(\App\Models\Sample\Color::class, 'color_id');
    }

    public function uom()
    {
        return $this->belongsTo(\App\Models\Setting\Uom::class, 'uom_id');
    }

    public function supplier()
    {
        return $this->belongsTo(\App\Models\User::class, 'supplier_id');
    }
}
