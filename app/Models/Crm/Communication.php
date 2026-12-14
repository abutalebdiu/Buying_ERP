<?php

namespace App\Models\Crm;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Communication extends Model
{
    use Searchable, SoftDeletes;

    protected $table = 'communications';

    protected $guarded = ['id'];

    protected $casts = [
        'happened_at' => 'datetime',
        'next_action_on' => 'date',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function related()
    {
        return $this->belongsTo(\App\Models\User::class, 'related_id');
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
