<?php

namespace App\Models\Lc;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExportLoan extends Model
{
    use Searchable, SoftDeletes, \App\Traits\LcRecord;

    protected $table = 'export_loans';

    protected $guarded = ['id'];

    protected $casts = [
        'disbursed_on' => 'date',
        'amount' => 'decimal:4',
        'exchange_rate' => 'decimal:6',
        'base_amount' => 'decimal:2',
        'interest_rate' => 'decimal:4',
        'due_on' => 'date',
        'adjusted_amount' => 'decimal:4',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function bankFacility()
    {
        return $this->belongsTo(\App\Models\Lc\BankFacility::class, 'bank_facility_id');
    }

    public function lc()
    {
        return $this->belongsTo(\App\Models\Lc\Lc::class, 'lc_id');
    }

    public function salesContract()
    {
        return $this->belongsTo(\App\Models\Commercial\SalesContract::class, 'sales_contract_id');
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
