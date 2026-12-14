<?php

namespace App\Models\Sample;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TechPack extends Model
{
    use Searchable, SoftDeletes;

    protected $table = 'tech_packs';

    protected $guarded = ['id'];

    protected $casts = [
        'received_on' => 'date',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function style()
    {
        return $this->belongsTo(\App\Models\Sample\Style::class, 'style_id');
    }

    public function entryuser()
    {
        return $this->belongsTo(\App\Models\Admin::class, 'entry_id');
    }

    public function edituser()
    {
        return $this->belongsTo(\App\Models\Admin::class, 'edit_id');
    }

    public function deleteuser()
    {
        return $this->belongsTo(\App\Models\Admin::class, 'deleted_id');
    }
}
