<?php

namespace App\Models\HR;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Vehicle extends Model
{
    use Searchable, SoftDeletes, \App\Traits\HrRecord;

    protected $table = 'vehicles';

    protected $guarded = ['id'];

    protected $casts = [
        'fitness_expires_on' => 'date',
        'tax_token_expires_on' => 'date',
        'insurance_expires_on' => 'date',
        'route_permit_expires_on' => 'date',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function branch()
    {
        return $this->belongsTo(\App\Models\Setting\Branch::class, 'branch_id');
    }

    public function asset()
    {
        return $this->belongsTo(\App\Models\Report\Asset::class, 'asset_id');
    }

    public function driver()
    {
        return $this->belongsTo(\App\Models\HR\Employee::class, 'driver_id');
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
