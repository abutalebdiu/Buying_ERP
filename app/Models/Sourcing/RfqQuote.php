<?php

namespace App\Models\Sourcing;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;

class RfqQuote extends Model
{
    use Searchable, \App\Traits\SourcingApproval;

    protected $table = 'rfq_quotes';

    protected $guarded = ['id'];

    protected $casts = [
        'price' => 'decimal:4',
        'exchange_rate' => 'decimal:6',
        'base_amount' => 'decimal:2',
        'valid_until' => 'date',
    ];

    public function rfq()
    {
        return $this->belongsTo(\App\Models\Sourcing\Rfq::class, 'rfq_id');
    }

    public function factory()
    {
        return $this->belongsTo(\App\Models\User::class, 'factory_id');
    }

    public function currency()
    {
        return $this->belongsTo(\App\Models\Setting\Currency::class, 'currency_id');
    }
}
