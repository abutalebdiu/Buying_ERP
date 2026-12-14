<?php

namespace App\Models\Lc;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;

class LcOrder extends Model
{
    use Searchable, \App\Traits\LcRecord;

    protected $table = 'lc_orders';

    protected $guarded = ['id'];

    protected $casts = [
        'value' => 'decimal:4',
    ];

    public function lc()
    {
        return $this->belongsTo(\App\Models\Lc\Lc::class, 'lc_id');
    }

    public function order()
    {
        return $this->belongsTo(\App\Models\Order\Order::class, 'order_id');
    }
}
