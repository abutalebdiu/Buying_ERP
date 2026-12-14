<?php

namespace App\Models\Lc;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LcDocumentSubmission extends Model
{
    use Searchable, SoftDeletes, \App\Traits\LcRecord;

    protected $table = 'lc_document_submissions';

    protected $guarded = ['id'];

    protected $casts = [
        'submitted_on' => 'date',
        'amount' => 'decimal:4',
        'exchange_rate' => 'decimal:6',
        'base_amount' => 'decimal:2',
        'accepted_on' => 'date',
        'maturity_on' => 'date',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function lc()
    {
        return $this->belongsTo(\App\Models\Lc\Lc::class, 'lc_id');
    }

    public function commercialInvoice()
    {
        return $this->belongsTo(\App\Models\Commercial\CommercialInvoice::class, 'commercial_invoice_id');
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
