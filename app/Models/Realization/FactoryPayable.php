<?php

namespace App\Models\Realization;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class FactoryPayable extends Model
{
    use Searchable, SoftDeletes, \App\Traits\IncomeRecord;

    protected $table = 'factory_payables';

    protected $guarded = ['id'];

    protected $casts = [
        'exchange_rate' => 'decimal:6',
        'amount' => 'decimal:4',
        'base_amount' => 'decimal:2',
        'due_on' => 'date',
        'paid_amount' => 'decimal:4',
        'paid_on' => 'date',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function factory()
    {
        return $this->belongsTo(\App\Models\User::class, 'factory_id');
    }

    public function order()
    {
        return $this->belongsTo(\App\Models\Order\Order::class, 'order_id');
    }

    public function realization()
    {
        return $this->belongsTo(\App\Models\Realization\Realization::class, 'realization_id');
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
