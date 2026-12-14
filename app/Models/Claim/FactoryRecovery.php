<?php

namespace App\Models\Claim;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class FactoryRecovery extends Model
{
    use Searchable, SoftDeletes, \App\Traits\IncomeRecord;

    protected $table = 'factory_recoveries';

    protected $guarded = ['id'];

    protected $casts = [
        'amount' => 'decimal:4',
        'exchange_rate' => 'decimal:6',
        'base_amount' => 'decimal:2',
        'recovered_on' => 'date',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function buyerClaim()
    {
        return $this->belongsTo(\App\Models\Claim\BuyerClaim::class, 'buyer_claim_id');
    }

    public function factory()
    {
        return $this->belongsTo(\App\Models\User::class, 'factory_id');
    }

    public function currency()
    {
        return $this->belongsTo(\App\Models\Setting\Currency::class, 'currency_id');
    }

    public function account()
    {
        return $this->belongsTo(\App\Models\Account\Account::class, 'account_id');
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
