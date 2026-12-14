<?php

namespace App\Models\Budget;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Budget extends Model
{
    use Searchable, SoftDeletes, \App\Traits\BudgetRecord;

    protected $table = 'budgets';

    protected $guarded = ['id'];

    protected $casts = [
        'approved_at' => 'datetime',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function financialYear()
    {
        return $this->belongsTo(\App\Models\Account\FinancialYear::class, 'financial_year_id');
    }

    public function branch()
    {
        return $this->belongsTo(\App\Models\Setting\Branch::class, 'branch_id');
    }

    public function costCenter()
    {
        return $this->belongsTo(\App\Models\Setting\CostCenter::class, 'cost_center_id');
    }

    public function approvedBy()
    {
        return $this->belongsTo(\App\Models\Admin::class, 'approved_by');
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
