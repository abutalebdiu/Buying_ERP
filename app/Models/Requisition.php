<?php

namespace App\Models;

use App\Models\Admin;
use App\Models\HR\Employee;
use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;

class Requisition extends Model
{

    /** The admin who approved or rejected it. */
    public function approvedby()
    {
        return $this->belongsTo(\App\Models\Admin::class, 'approved_id');
    }

    /** Approved documents only — what reports and downstream actions should see. */
    public function scopeApproved($query)
    {
        return $query->where('approval_status', 'Approved');
    }

    public function scopePendingApproval($query)
    {
        return $query->where('approval_status', 'Pending');
    }

    use Searchable;

    protected $guarded = [];

    protected $casts = ['terms' => 'array', 'closed_at' => 'datetime'];

    /** The goods have come back: what was sold and returned is recorded. */
    public function isClosed(): bool
    {
        return $this->closed_at !== null;
    }

    /** Issued goods still out with the employee. */
    public function scopeAwaitingReturn($query)
    {
        return $query->where('approval_status', 'Approved')->whereNull('closed_at');
    }

    /** The admin who recorded the return. */
    public function closedby()
    {
        return $this->belongsTo(\App\Models\Admin::class, 'closed_id');
    }

    /**
     * Without a chosen date the lists show today and yesterday only.
     */
    public static function defaultFrom(): string
    {
        return now()->subDay()->toDateString();
    }


    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }
    public function requisitiondetail()
    {
        return $this->hasMany(RequisitionDetail::class);
    }
    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function entryuser()
    {
        return $this->belongsTo(Admin::class, 'entry_id');
    }

    public function edituser()
    {
        return $this->belongsTo(Admin::class, 'edit_id');
    }

    public function deleteuser()
    {
        return $this->belongsTo(Admin::class, 'deleted_id');
    }
}
