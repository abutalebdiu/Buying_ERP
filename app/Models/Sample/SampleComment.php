<?php

namespace App\Models\Sample;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;

class SampleComment extends Model
{
    use Searchable;

    protected $table = 'sample_comments';

    protected $guarded = ['id'];

    protected $casts = [
        'commented_on' => 'date',
    ];

    public function sample()
    {
        return $this->belongsTo(\App\Models\Sample\Sample::class, 'sample_id');
    }
}
