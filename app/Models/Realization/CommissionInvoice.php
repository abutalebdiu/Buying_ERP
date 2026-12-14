<?php

namespace App\Models\Realization;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CommissionInvoice extends Model
{
    use Searchable, SoftDeletes, \App\Traits\IncomeRecord;

    protected $table = 'commission_invoices';

    protected $guarded = ['id'];

    protected $casts = [
        'invoice_on' => 'date',
        'exchange_rate' => 'decimal:6',
        'amount' => 'decimal:4',
        'base_amount' => 'decimal:2',
        'due_on' => 'date',
        'received_amount' => 'decimal:4',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function payer()
    {
        return $this->belongsTo(\App\Models\User::class, 'payer_id');
    }

    public function order()
    {
        return $this->belongsTo(\App\Models\Order\Order::class, 'order_id');
    }

    public function shipment()
    {
        return $this->belongsTo(\App\Models\Commercial\Shipment::class, 'shipment_id');
    }

    public function commissionAgreement()
    {
        return $this->belongsTo(\App\Models\Costing\CommissionAgreement::class, 'commission_agreement_id');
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
