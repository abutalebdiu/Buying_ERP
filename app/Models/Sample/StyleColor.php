<?php

namespace App\Models\Sample;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;

class StyleColor extends Model
{
    use Searchable;

    protected $table = 'style_colors';

    protected $guarded = ['id'];

    public function style()
    {
        return $this->belongsTo(\App\Models\Sample\Style::class, 'style_id');
    }

    public function color()
    {
        return $this->belongsTo(\App\Models\Sample\Color::class, 'color_id');
    }
}
