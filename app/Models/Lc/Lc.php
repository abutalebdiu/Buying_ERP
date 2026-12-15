<?php

namespace App\Models\Lc;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lc extends Model
{
    use Searchable, SoftDeletes, \App\Traits\LcRecord;

    protected $table = 'lcs';

    protected $guarded = ['id'];

    protected $casts = [
        'ud_date' => 'date',
        'is_own' => 'boolean',
        'exchange_rate' => 'decimal:6',
        'base_amount' => 'decimal:2',
        'amount' => 'decimal:4',
        'freight_amount' => 'decimal:4',
        'insurance_amount' => 'decimal:4',
        'commission_amount' => 'decimal:4',
        'tolerance_pct' => 'decimal:4',
        'issued_on' => 'date',
        'expires_on' => 'date',
        'last_ship_on' => 'date',
        'partial_allowed' => 'boolean',
        'transship_allowed' => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function buyer()
    {
        return $this->belongsTo(\App\Models\User::class, 'buyer_id');
    }

    public function beneficiary()
    {
        return $this->belongsTo(\App\Models\User::class, 'beneficiary_id');
    }

    public function account()
    {
        return $this->belongsTo(\App\Models\Account\Account::class, 'account_id');
    }

    public function currency()
    {
        return $this->belongsTo(\App\Models\Setting\Currency::class, 'currency_id');
    }

    public function paymentTerm()
    {
        return $this->belongsTo(\App\Models\Setting\PaymentTerm::class, 'payment_term_id');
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
