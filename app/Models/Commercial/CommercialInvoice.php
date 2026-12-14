<?php

namespace App\Models\Commercial;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CommercialInvoice extends Model
{
    use Searchable, SoftDeletes, \App\Traits\ExportDocument;

    protected $table = 'commercial_invoices';

    protected $guarded = ['id'];

    protected $casts = [
        'ci_date' => 'date',
        'exchange_rate' => 'decimal:6',
        'total' => 'decimal:4',
        'base_total' => 'decimal:2',
        'finalized_at' => 'datetime',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function shipment()
    {
        return $this->belongsTo(\App\Models\Commercial\Shipment::class, 'shipment_id');
    }

    public function buyer()
    {
        return $this->belongsTo(\App\Models\User::class, 'buyer_id');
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

    public function finalizedBy()
    {
        return $this->belongsTo(\App\Models\Admin::class, 'finalized_by');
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
