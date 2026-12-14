<?php

namespace App\Models\Sourcing;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Rfq extends Model
{
    use Searchable, SoftDeletes, \App\Traits\SourcingApproval;

    protected $table = 'rfqs';

    protected $guarded = ['id'];

    protected $casts = [
        'qty' => 'decimal:3',
        'due_on' => 'date',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function style()
    {
        return $this->belongsTo(\App\Models\Sample\Style::class, 'style_id');
    }

    public function order()
    {
        return $this->belongsTo(\App\Models\Order\Order::class, 'order_id');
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
