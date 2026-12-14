<?php

namespace App\Models\Setting;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Uom extends Model
{
    use Searchable, SoftDeletes;

    protected $table = 'uoms';

    protected $guarded = ['id'];

    protected $casts = [
        'factor' => 'decimal:6',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function baseUom()
    {
        return $this->belongsTo(\App\Models\Setting\Uom::class, 'base_uom_id');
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
