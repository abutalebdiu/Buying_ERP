<?php

namespace App\Models\Lc;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;

class BtbAcceptance extends Model
{
    use Searchable, \App\Traits\LcRecord;

    protected $table = 'btb_acceptances';

    protected $guarded = ['id'];

    protected $casts = [
        'docs_received_on' => 'date',
        'accepted_on' => 'date',
        'amount' => 'decimal:4',
        'maturity_on' => 'date',
        'paid_on' => 'date',
    ];

    public function btbLc()
    {
        return $this->belongsTo(\App\Models\Lc\BtbLc::class, 'btb_lc_id');
    }
}
