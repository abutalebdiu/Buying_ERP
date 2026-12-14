<?php

namespace App\Models\Asset;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AssetMaintenance extends Model
{
    use Searchable, SoftDeletes, \App\Traits\HrRecord;

    protected $table = 'asset_maintenances';

    protected $guarded = ['id'];

    protected $casts = [
        'serviced_on' => 'date',
        'cost' => 'decimal:2',
        'next_due_on' => 'date',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function asset()
    {
        return $this->belongsTo(\App\Models\Report\Asset::class, 'asset_id');
    }

    public function vendor()
    {
        return $this->belongsTo(\App\Models\User::class, 'vendor_id');
    }

    public function expense()
    {
        return $this->belongsTo(\App\Models\Expense\Expense::class, 'expense_id');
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
