<?php

namespace App\Models\Commercial;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;

class SalesContractOrder extends Model
{
    use Searchable;

    protected $table = 'sales_contract_orders';

    protected $guarded = ['id'];

    protected $casts = [
        'value' => 'decimal:4',
    ];

    public function salesContract()
    {
        return $this->belongsTo(\App\Models\Commercial\SalesContract::class, 'sales_contract_id');
    }

    public function order()
    {
        return $this->belongsTo(\App\Models\Order\Order::class, 'order_id');
    }
}
