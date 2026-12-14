<?php

namespace App\Models\Claim;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;

class ClaimLine extends Model
{
    use Searchable, \App\Traits\IncomeRecord;

    protected $table = 'claim_lines';

    protected $guarded = ['id'];

    protected $casts = [
        'qty' => 'decimal:3',
        'amount' => 'decimal:4',
    ];

    public function buyerClaim()
    {
        return $this->belongsTo(\App\Models\Claim\BuyerClaim::class, 'buyer_claim_id');
    }

    public function orderDetail()
    {
        return $this->belongsTo(\App\Models\Order\OrderDetail::class, 'order_detail_id');
    }

    public function defectCode()
    {
        return $this->belongsTo(\App\Models\Quality\DefectCode::class, 'defect_code_id');
    }
}
