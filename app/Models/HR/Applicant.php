<?php

namespace App\Models\HR;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Applicant extends Model
{
    use Searchable, SoftDeletes, \App\Traits\HrRecord;

    protected $table = 'applicants';

    protected $guarded = ['id'];

    protected $casts = [
        'applied_on' => 'date',
        'experience_years' => 'decimal:1',
        'expected_salary' => 'decimal:2',
        'interview_at' => 'datetime',
        'interview_score' => 'decimal:4',
        'offered_salary' => 'decimal:2',
        'joining_on' => 'date',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function jobPost()
    {
        return $this->belongsTo(\App\Models\HR\JobPost::class, 'job_post_id');
    }

    public function employee()
    {
        return $this->belongsTo(\App\Models\HR\Employee::class, 'employee_id');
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
