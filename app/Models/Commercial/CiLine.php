<?php

namespace App\Models\Commercial;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;

class CiLine extends Model
{
    use Searchable, \App\Traits\ExportLine;

    protected $table = 'ci_lines';

    protected $guarded = ['id'];

    protected $casts = [
        'qty' => 'decimal:3',
        'unit_price' => 'decimal:4',
        'amount' => 'decimal:4',
    ];

    public function commercialInvoice()
    {
        return $this->belongsTo(\App\Models\Commercial\CommercialInvoice::class, 'commercial_invoice_id');
    }

    public function orderDetail()
    {
        return $this->belongsTo(\App\Models\Order\OrderDetail::class, 'order_detail_id');
    }

    public function hsCode()
    {
        return $this->belongsTo(\App\Models\Setting\HsCode::class, 'hs_code_id');
    }

    public function uom()
    {
        return $this->belongsTo(\App\Models\Setting\Uom::class, 'uom_id');
    }
}
