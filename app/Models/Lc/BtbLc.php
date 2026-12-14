<?php

namespace App\Models\Lc;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BtbLc extends Model
{
    use Searchable, SoftDeletes, \App\Traits\LcRecord;

    protected $table = 'btb_lcs';

    protected $guarded = ['id'];

    protected $casts = [
        'exchange_rate' => 'decimal:6',
        'base_amount' => 'decimal:2',
        'amount' => 'decimal:4',
        'margin_pct' => 'decimal:4',
        'margin_amount' => 'decimal:4',
        'issued_on' => 'date',
        'expires_on' => 'date',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function masterLc()
    {
        return $this->belongsTo(\App\Models\Lc\Lc::class, 'master_lc_id');
    }

    public function salesContract()
    {
        return $this->belongsTo(\App\Models\Commercial\SalesContract::class, 'sales_contract_id');
    }

    public function supplier()
    {
        return $this->belongsTo(\App\Models\User::class, 'supplier_id');
    }

    public function account()
    {
        return $this->belongsTo(\App\Models\Account\Account::class, 'account_id');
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
