<?php

namespace App\Models\HR;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TravelRequest extends Model
{
    use Searchable, SoftDeletes, \App\Traits\HrRecord;

    protected $table = 'travel_requests';

    protected $guarded = ['id'];

    protected $casts = [
        'from_on' => 'date',
        'to_on' => 'date',
        'estimated_cost' => 'decimal:2',
        'advance' => 'decimal:2',
        'approved_at' => 'datetime',
        'actual_cost' => 'decimal:2',
        'settled_on' => 'date',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function employee()
    {
        return $this->belongsTo(\App\Models\HR\Employee::class, 'employee_id');
    }

    public function vehicle()
    {
        return $this->belongsTo(\App\Models\HR\Vehicle::class, 'vehicle_id');
    }

    public function approvedBy()
    {
        return $this->belongsTo(\App\Models\Admin::class, 'approved_by');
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
