<?php

namespace App\Models\Inventory;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Grn extends Model
{
    use Searchable, SoftDeletes, \App\Traits\InventoryDocument;

    protected $table = 'grns';

    protected $guarded = ['id'];

    protected $casts = [
        'received_on' => 'date',
        'posted_at' => 'datetime',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function warehouse()
    {
        return $this->belongsTo(\App\Models\Warehouse\Warehouse::class, 'warehouse_id');
    }

    public function supplier()
    {
        return $this->belongsTo(\App\Models\User::class, 'supplier_id');
    }

    public function purchase()
    {
        return $this->belongsTo(\App\Models\Order\Purchse::class, 'purchase_id');
    }

    public function materialBooking()
    {
        return $this->belongsTo(\App\Models\Sourcing\MaterialBooking::class, 'material_booking_id');
    }

    public function postedBy()
    {
        return $this->belongsTo(\App\Models\Admin::class, 'posted_by');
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
