<?php

namespace App\Models\Quality;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Inspection extends Model
{
    use Searchable, SoftDeletes, \App\Traits\InspectionWorkflow;

    protected $table = 'inspections';

    protected $guarded = ['id'];

    protected $casts = [
        'inspected_on' => 'date',
        'lot_qty' => 'decimal:3',
        'sample_qty' => 'decimal:3',
        'finished_at' => 'datetime',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function order()
    {
        return $this->belongsTo(\App\Models\Order\Order::class, 'order_id');
    }

    public function orderDelivery()
    {
        return $this->belongsTo(\App\Models\Merchandising\OrderDelivery::class, 'order_delivery_id');
    }

    public function factory()
    {
        return $this->belongsTo(\App\Models\User::class, 'factory_id');
    }

    public function inspector()
    {
        return $this->belongsTo(\App\Models\HR\Employee::class, 'inspector_id');
    }

    public function thirdParty()
    {
        return $this->belongsTo(\App\Models\User::class, 'third_party_id');
    }

    public function aqlPlan()
    {
        return $this->belongsTo(\App\Models\Quality\AqlPlan::class, 'aql_plan_id');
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
