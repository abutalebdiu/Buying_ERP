<?php

namespace App\Models\Logistics;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ShipmentEvent extends Model
{
    use Searchable, SoftDeletes, \App\Traits\LogisticsRecord;

    protected $table = 'shipment_events';

    protected $guarded = ['id'];

    protected $casts = [
        'happened_at' => 'datetime',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function shipment()
    {
        return $this->belongsTo(\App\Models\Commercial\Shipment::class, 'shipment_id');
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
