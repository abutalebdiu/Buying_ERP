<?php

namespace App\Models\Costing;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CostSheet extends Model
{
    use Searchable, SoftDeletes, \App\Traits\FillsCommissionFromAgreement;

    protected $table = 'cost_sheets';

    protected $guarded = ['id'];

    protected $casts = [
        'exchange_rate' => 'decimal:6',
        'base_amount' => 'decimal:2',
        'qty' => 'decimal:3',
        'factory_price' => 'decimal:4',
        'commission_rate' => 'decimal:6',
        'target_price' => 'decimal:4',
        'final_price' => 'decimal:4',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function style()
    {
        return $this->belongsTo(\App\Models\Sample\Style::class, 'style_id');
    }

    public function buyer()
    {
        return $this->belongsTo(\App\Models\User::class, 'buyer_id');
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
