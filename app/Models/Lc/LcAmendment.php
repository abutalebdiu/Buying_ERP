<?php

namespace App\Models\Lc;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;

class LcAmendment extends Model
{
    use Searchable, \App\Traits\LcRecord;

    protected $table = 'lc_amendments';

    protected $guarded = ['id'];

    protected $casts = [
        'amended_on' => 'date',
        'new_amount' => 'decimal:4',
        'new_expires_on' => 'date',
        'new_last_ship_on' => 'date',
        'accepted_on' => 'date',
    ];

    public function lc()
    {
        return $this->belongsTo(\App\Models\Lc\Lc::class, 'lc_id');
    }
}
