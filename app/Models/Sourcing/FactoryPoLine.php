<?php

namespace App\Models\Sourcing;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;

class FactoryPoLine extends Model
{
    use Searchable, \App\Traits\FactoryPoLineTotals;

    protected $table = 'factory_po_lines';

    protected $guarded = ['id'];

    protected $casts = [
        'qty' => 'decimal:3',
        'price' => 'decimal:4',
        'amount' => 'decimal:4',
    ];

    public function factoryPo()
    {
        return $this->belongsTo(\App\Models\Sourcing\FactoryPo::class, 'factory_po_id');
    }

    public function orderDetail()
    {
        return $this->belongsTo(\App\Models\Order\OrderDetail::class, 'order_detail_id');
    }
}
