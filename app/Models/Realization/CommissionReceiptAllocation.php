<?php

namespace App\Models\Realization;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;

class CommissionReceiptAllocation extends Model
{
    use Searchable, \App\Traits\IncomeRecord;

    protected $table = 'commission_receipt_allocations';

    protected $guarded = ['id'];

    protected $casts = [
        'amount' => 'decimal:4',
    ];

    public function commissionReceipt()
    {
        return $this->belongsTo(\App\Models\Realization\CommissionReceipt::class, 'commission_receipt_id');
    }

    public function commissionInvoice()
    {
        return $this->belongsTo(\App\Models\Realization\CommissionInvoice::class, 'commission_invoice_id');
    }
}
