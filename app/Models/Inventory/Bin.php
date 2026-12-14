<?php

namespace App\Models\Inventory;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Bin extends Model
{
    use Searchable, SoftDeletes, \App\Traits\GuardsStockPlace;

    protected $table = 'bins';

    protected $guarded = ['id'];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function warehouse()
    {
        return $this->belongsTo(\App\Models\Warehouse\Warehouse::class, 'warehouse_id');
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
