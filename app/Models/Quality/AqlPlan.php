<?php

namespace App\Models\Quality;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AqlPlan extends Model
{
    use Searchable, SoftDeletes;

    protected $table = 'aql_plans';

    protected $guarded = ['id'];

    protected $casts = [
        'aql_critical' => 'decimal:4',
        'aql_major' => 'decimal:4',
        'aql_minor' => 'decimal:4',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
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
