<?php

namespace App\Models\Costing;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;

class CommissionRule extends Model
{
    use Searchable, \App\Traits\DescribesCommissionScope;

    protected $table = 'commission_rules';

    protected $guarded = ['id'];

    protected $casts = [
        'rate' => 'decimal:6',
        'min_qty' => 'decimal:3',
    ];

    public function commissionAgreement()
    {
        return $this->belongsTo(\App\Models\Costing\CommissionAgreement::class, 'commission_agreement_id');
    }
}
