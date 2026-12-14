<?php

namespace App\Models\Commercial;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PackingList extends Model
{
    use Searchable, SoftDeletes, \App\Traits\ExportDocument;

    protected $table = 'packing_lists';

    protected $guarded = ['id'];

    protected $casts = [
        'net_kg' => 'decimal:3',
        'gross_kg' => 'decimal:3',
        'cbm' => 'decimal:3',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function shipment()
    {
        return $this->belongsTo(\App\Models\Commercial\Shipment::class, 'shipment_id');
    }

    public function commercialInvoice()
    {
        return $this->belongsTo(\App\Models\Commercial\CommercialInvoice::class, 'commercial_invoice_id');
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
