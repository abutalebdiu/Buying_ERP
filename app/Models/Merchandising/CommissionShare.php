<?php

namespace App\Models\Merchandising;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CommissionShare extends Model
{
    use Searchable, SoftDeletes, \App\Traits\ComputesCommissionShare;

    protected $table = 'commission_shares';

    protected $guarded = ['id'];

    protected $casts = [
        'rate' => 'decimal:6',
        'amount' => 'decimal:4',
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
