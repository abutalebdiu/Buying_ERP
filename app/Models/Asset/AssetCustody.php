<?php

namespace App\Models\Asset;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AssetCustody extends Model
{
    use Searchable, SoftDeletes, \App\Traits\HrRecord;

    protected $table = 'asset_custodies';

    protected $guarded = ['id'];

    protected $casts = [
        'given_on' => 'date',
        'returned_on' => 'date',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function asset()
    {
        return $this->belongsTo(\App\Models\Report\Asset::class, 'asset_id');
    }

    public function employee()
    {
        return $this->belongsTo(\App\Models\HR\Employee::class, 'employee_id');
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
