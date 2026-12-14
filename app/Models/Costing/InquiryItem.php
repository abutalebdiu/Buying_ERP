<?php

namespace App\Models\Costing;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;

class InquiryItem extends Model
{
    use Searchable;

    protected $table = 'inquiry_items';

    protected $guarded = ['id'];

    protected $casts = [
        'qty' => 'decimal:3',
        'target_price' => 'decimal:4',
    ];

    public function inquiry()
    {
        return $this->belongsTo(\App\Models\Costing\Inquiry::class, 'inquiry_id');
    }

    public function style()
    {
        return $this->belongsTo(\App\Models\Sample\Style::class, 'style_id');
    }

    public function uom()
    {
        return $this->belongsTo(\App\Models\Setting\Uom::class, 'uom_id');
    }
}
