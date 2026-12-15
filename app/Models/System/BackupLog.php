<?php

namespace App\Models\System;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BackupLog extends Model
{
    use Searchable, SoftDeletes;

    protected $table = 'backup_logs';

    protected $guarded = ['id'];

    protected $casts = [
        'size_mb' => 'decimal:3',
        'offsite_ok' => 'boolean',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
        'offsite_at' => 'datetime',
        'checked_at' => 'datetime',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function runBy()
    {
        return $this->belongsTo(\App\Models\Admin::class, 'run_by');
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
