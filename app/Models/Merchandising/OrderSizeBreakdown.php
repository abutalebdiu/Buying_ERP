<?php

namespace App\Models\Merchandising;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;

class OrderSizeBreakdown extends Model
{
    use Searchable;

    protected $table = 'order_size_breakdowns';

    protected $guarded = ['id'];

    protected $casts = [
        'qty' => 'decimal:3',
        'price' => 'decimal:4',
    ];

    public function orderDetail()
    {
        return $this->belongsTo(\App\Models\Order\OrderDetail::class, 'order_detail_id');
    }

    public function color()
    {
        return $this->belongsTo(\App\Models\Sample\Color::class, 'color_id');
    }

    public function size()
    {
        return $this->belongsTo(\App\Models\Sample\Size::class, 'size_id');
    }
}
