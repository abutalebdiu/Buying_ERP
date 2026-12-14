<?php

namespace App\Models\Crm;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Opportunity extends Model
{
    use Searchable, SoftDeletes;

    protected $table = 'opportunities';

    protected $guarded = ['id'];

    protected $casts = [
        'expected_value' => 'decimal:4',
        'exchange_rate' => 'decimal:6',
        'base_amount' => 'decimal:2',
        'expected_close' => 'date',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function buyer()
    {
        return $this->belongsTo(\App\Models\User::class, 'buyer_id');
    }

    public function currency()
    {
        return $this->belongsTo(\App\Models\Setting\Currency::class, 'currency_id');
    }

    public function owner()
    {
        return $this->belongsTo(\App\Models\HR\Employee::class, 'owner_id');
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
