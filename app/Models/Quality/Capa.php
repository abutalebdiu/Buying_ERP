<?php

namespace App\Models\Quality;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Capa extends Model
{
    use Searchable, SoftDeletes;

    protected $table = 'capas';

    protected $guarded = ['id'];

    protected $casts = [
        'due_on' => 'date',
        'closed_on' => 'date',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function inspection()
    {
        return $this->belongsTo(\App\Models\Quality\Inspection::class, 'inspection_id');
    }

    public function owner()
    {
        return $this->belongsTo(\App\Models\HR\Employee::class, 'owner_id');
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
