<?php

namespace App\Models\Finance;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PeriodLock extends Model
{
    use Searchable, SoftDeletes, \App\Traits\FinanceRecord;

    protected $table = 'period_locks';

    protected $guarded = ['id'];

    protected $casts = [
        'locked_at' => 'datetime',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function financialYear()
    {
        return $this->belongsTo(\App\Models\Account\FinancialYear::class, 'financial_year_id');
    }

    public function lockedBy()
    {
        return $this->belongsTo(\App\Models\Admin::class, 'locked_by');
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
