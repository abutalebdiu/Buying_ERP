<?php

namespace App\Models\HR;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class JobPost extends Model
{
    use Searchable, SoftDeletes, \App\Traits\HrRecord;

    protected $table = 'job_posts';

    protected $guarded = ['id'];

    protected $casts = [
        'opens_on' => 'date',
        'closes_on' => 'date',
        'salary_from' => 'decimal:2',
        'salary_to' => 'decimal:2',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function department()
    {
        return $this->belongsTo(\App\Models\HR\Department::class, 'department_id');
    }

    public function designation()
    {
        return $this->belongsTo(\App\Models\HR\Designation::class, 'designation_id');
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
