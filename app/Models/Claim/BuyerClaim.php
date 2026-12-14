<?php

namespace App\Models\Claim;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BuyerClaim extends Model
{
    use Searchable, SoftDeletes, \App\Traits\IncomeRecord;

    protected $table = 'buyer_claims';

    protected $guarded = ['id'];

    protected $casts = [
        'claimed_on' => 'date',
        'exchange_rate' => 'decimal:6',
        'base_amount' => 'decimal:2',
        'claimed_amount' => 'decimal:4',
        'agreed_amount' => 'decimal:4',
        'buyer_share' => 'decimal:4',
        'factory_share' => 'decimal:4',
        'own_share' => 'decimal:4',
        'settled_on' => 'date',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function buyer()
    {
        return $this->belongsTo(\App\Models\User::class, 'buyer_id');
    }

    public function order()
    {
        return $this->belongsTo(\App\Models\Order\Order::class, 'order_id');
    }

    public function shipment()
    {
        return $this->belongsTo(\App\Models\Commercial\Shipment::class, 'shipment_id');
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
