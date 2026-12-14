<?php

namespace App\Models\Logistics;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Booking extends Model
{
    use Searchable, SoftDeletes, \App\Traits\LogisticsRecord;

    protected $table = 'bookings';

    protected $guarded = ['id'];

    protected $casts = [
        'booked_on' => 'date',
        'cut_off' => 'datetime',
        'etd' => 'date',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function shipment()
    {
        return $this->belongsTo(\App\Models\Commercial\Shipment::class, 'shipment_id');
    }

    public function forwarder()
    {
        return $this->belongsTo(\App\Models\User::class, 'forwarder_id');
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
