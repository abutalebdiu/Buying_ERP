<?php

namespace App\Models\Commercial;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;

class Carton extends Model
{
    use Searchable, \App\Traits\ExportLine;

    protected $table = 'cartons';

    protected $guarded = ['id'];

    protected $casts = [
        'net_kg' => 'decimal:3',
        'gross_kg' => 'decimal:3',
    ];

    public function packingList()
    {
        return $this->belongsTo(\App\Models\Commercial\PackingList::class, 'packing_list_id');
    }

    public function orderDetail()
    {
        return $this->belongsTo(\App\Models\Order\OrderDetail::class, 'order_detail_id');
    }

    public function color()
    {
        return $this->belongsTo(\App\Models\Sample\Color::class, 'color_id');
    }
}
