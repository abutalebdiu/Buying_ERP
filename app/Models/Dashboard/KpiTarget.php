<?php

namespace App\Models\Dashboard;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class KpiTarget extends Model
{
    use Searchable, SoftDeletes, \App\Traits\KpiPeriod;

    protected $table = 'kpi_targets';

    protected $guarded = ['id'];

    protected $casts = [
        'target' => 'decimal:2',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function branch()
    {
        return $this->belongsTo(\App\Models\Setting\Branch::class, 'branch_id');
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
