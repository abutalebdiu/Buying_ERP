<?php

namespace App\Models\Commercial;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;

class ShipmentLine extends Model
{
    use Searchable, \App\Traits\ExportLine;

    protected $table = 'shipment_lines';

    protected $guarded = ['id'];

    protected $casts = [
        'qty' => 'decimal:3',
        'fob_value' => 'decimal:4',
    ];

    public function shipment()
    {
        return $this->belongsTo(\App\Models\Commercial\Shipment::class, 'shipment_id');
    }

    public function orderDetail()
    {
        return $this->belongsTo(\App\Models\Order\OrderDetail::class, 'order_detail_id');
    }

    public function orderDelivery()
    {
        return $this->belongsTo(\App\Models\Merchandising\OrderDelivery::class, 'order_delivery_id');
    }
}
