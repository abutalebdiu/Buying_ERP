<?php

namespace App\Models\Claim;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CreditDebitNote extends Model
{
    use Searchable, SoftDeletes, \App\Traits\IncomeRecord;

    protected $table = 'credit_debit_notes';

    protected $guarded = ['id'];

    protected $casts = [
        'issued_on' => 'date',
        'exchange_rate' => 'decimal:6',
        'amount' => 'decimal:4',
        'base_amount' => 'decimal:2',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function party()
    {
        return $this->belongsTo(\App\Models\User::class, 'party_id');
    }

    public function buyerClaim()
    {
        return $this->belongsTo(\App\Models\Claim\BuyerClaim::class, 'buyer_claim_id');
    }

    public function commissionInvoice()
    {
        return $this->belongsTo(\App\Models\Realization\CommissionInvoice::class, 'commission_invoice_id');
    }

    public function factoryPayable()
    {
        return $this->belongsTo(\App\Models\Realization\FactoryPayable::class, 'factory_payable_id');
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
