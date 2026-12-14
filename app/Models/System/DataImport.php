<?php

namespace App\Models\System;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DataImport extends Model
{
    use Searchable, SoftDeletes;

    protected $table = 'data_imports';

    protected $guarded = ['id'];

    protected $casts = [
        'imported_at' => 'datetime',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function importedBy()
    {
        return $this->belongsTo(\App\Models\Admin::class, 'imported_by');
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
