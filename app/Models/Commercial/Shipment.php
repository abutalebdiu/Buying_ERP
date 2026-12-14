<?php

namespace App\Models\Commercial;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Shipment extends Model
{
    use Searchable, SoftDeletes, \App\Traits\ExportDocument;

    protected $table = 'shipments';

    protected $guarded = ['id'];

    protected $casts = [
        'ex_factory_on' => 'date',
        'etd' => 'date',
        'eta' => 'date',
        'bl_date' => 'date',
        'shipped_at' => 'datetime',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function buyer()
    {
        return $this->belongsTo(\App\Models\User::class, 'buyer_id');
    }

    public function factory()
    {
        return $this->belongsTo(\App\Models\User::class, 'factory_id');
    }

    public function incoterm()
    {
        return $this->belongsTo(\App\Models\Setting\Incoterm::class, 'incoterm_id');
    }

    public function loadingPort()
    {
        return $this->belongsTo(\App\Models\Setting\Port::class, 'loading_port_id');
    }

    public function dischargePort()
    {
        return $this->belongsTo(\App\Models\Setting\Port::class, 'discharge_port_id');
    }

    public function forwarder()
    {
        return $this->belongsTo(\App\Models\User::class, 'forwarder_id');
    }

    public function shippedBy()
    {
        return $this->belongsTo(\App\Models\Admin::class, 'shipped_by');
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
