<?php

namespace App\Models\Inventory;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class StockTransfer extends Model
{
    use Searchable, SoftDeletes, \App\Traits\InventoryDocument;

    protected $table = 'stock_transfers';

    protected $guarded = ['id'];

    protected $casts = [
        'transfer_on' => 'date',
        'posted_at' => 'datetime',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function fromWarehouse()
    {
        return $this->belongsTo(\App\Models\Warehouse\Warehouse::class, 'from_warehouse_id');
    }

    public function toWarehouse()
    {
        return $this->belongsTo(\App\Models\Warehouse\Warehouse::class, 'to_warehouse_id');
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
