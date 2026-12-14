<?php

namespace App\Models\Setting;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CostCenter extends Model
{
    use Searchable, SoftDeletes;

    protected $table = 'cost_centers';

    protected $guarded = ['id'];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function branch()
    {
        return $this->belongsTo(\App\Models\Setting\Branch::class, 'branch_id');
    }

    public function parent()
    {
        return $this->belongsTo(\App\Models\Setting\CostCenter::class, 'parent_id');
    }

    public function department()
    {
        return $this->belongsTo(\App\Models\HR\Department::class, 'department_id');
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
