<?php

namespace App\Models\Merchandising;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class OrderDelivery extends Model
{
    use Searchable, SoftDeletes;

    protected $table = 'order_deliveries';

    protected $guarded = ['id'];

    protected $casts = [
        'ex_factory_on' => 'date',
        'etd' => 'date',
        'qty' => 'decimal:3',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function order()
    {
        return $this->belongsTo(\App\Models\Order\Order::class, 'order_id');
    }

    public function orderDetail()
    {
        return $this->belongsTo(\App\Models\Order\OrderDetail::class, 'order_detail_id');
    }

    public function destinationPort()
    {
        return $this->belongsTo(\App\Models\Setting\Port::class, 'destination_port_id');
    }

    public function entryuser()
    {
        return $this->belongsTo(\App\Models\Admin::class, 'entry_id');
    }

    public function edituser()
    {
        return $this->belongsTo(\App\Models\Admin::class, 'edit_id');
    }

    public function deleteuser()
    {
        return $this->belongsTo(\App\Models\Admin::class, 'deleted_id');
    }
}
