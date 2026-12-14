<?php

namespace App\Models\Finance;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PostCosting extends Model
{
    use Searchable, SoftDeletes, \App\Traits\FinanceRecord;

    protected $table = 'post_costings';

    protected $guarded = ['id'];

    protected $casts = [
        'planned' => 'decimal:4',
        'actual' => 'decimal:4',
        'exchange_rate' => 'decimal:6',
        'base_amount' => 'decimal:2',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function order()
    {
        return $this->belongsTo(\App\Models\Order\Order::class, 'order_id');
    }

    public function costHead()
    {
        return $this->belongsTo(\App\Models\Costing\CostHead::class, 'cost_head_id');
    }

    public function currency()
    {
        return $this->belongsTo(\App\Models\Setting\Currency::class, 'currency_id');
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
