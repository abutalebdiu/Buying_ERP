<?php

namespace App\Models\Realization;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Realization extends Model
{
    use Searchable, SoftDeletes, \App\Traits\IncomeRecord;

    protected $table = 'realizations';

    protected $guarded = ['id'];

    protected $casts = [
        'value_on' => 'date',
        'exchange_rate' => 'decimal:6',
        'invoice_value' => 'decimal:4',
        'realized_amount' => 'decimal:4',
        'short_amount' => 'decimal:4',
        'bank_charges' => 'decimal:4',
        'base_amount' => 'decimal:2',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function commercialInvoice()
    {
        return $this->belongsTo(\App\Models\Commercial\CommercialInvoice::class, 'commercial_invoice_id');
    }

    public function lcDocumentSubmission()
    {
        return $this->belongsTo(\App\Models\Lc\LcDocumentSubmission::class, 'lc_document_submission_id');
    }

    public function billSubmission()
    {
        return $this->belongsTo(\App\Models\Realization\BillSubmission::class, 'bill_submission_id');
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
