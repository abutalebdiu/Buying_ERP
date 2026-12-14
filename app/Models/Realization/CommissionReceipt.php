<?php

namespace App\Models\Realization;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CommissionReceipt extends Model
{
    use Searchable, SoftDeletes, \App\Traits\IncomeRecord;

    protected $table = 'commission_receipts';

    protected $guarded = ['id'];

    protected $casts = [
        'received_on' => 'date',
        'exchange_rate' => 'decimal:6',
        'amount' => 'decimal:4',
        'base_amount' => 'decimal:2',
        'bank_charges' => 'decimal:4',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function payer()
    {
        return $this->belongsTo(\App\Models\User::class, 'payer_id');
    }

    public function account()
    {
        return $this->belongsTo(\App\Models\Account\Account::class, 'account_id');
    }

    public function currency()
    {
        return $this->belongsTo(\App\Models\Setting\Currency::class, 'currency_id');
    }

    public function journalEntry()
    {
        return $this->belongsTo(\App\Models\Account\JournalEntry::class, 'journal_entry_id');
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
