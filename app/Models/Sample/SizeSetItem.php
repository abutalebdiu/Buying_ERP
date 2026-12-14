<?php

namespace App\Models\Sample;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;

class SizeSetItem extends Model
{
    use Searchable;

    protected $table = 'size_set_items';

    protected $guarded = ['id'];

    public function sizeSet()
    {
        return $this->belongsTo(\App\Models\Sample\SizeSet::class, 'size_set_id');
    }

    public function size()
    {
        return $this->belongsTo(\App\Models\Sample\Size::class, 'size_id');
    }
}
