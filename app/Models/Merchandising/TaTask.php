<?php

namespace App\Models\Merchandising;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TaTask extends Model
{
    use Searchable, SoftDeletes;

    protected $table = 'ta_tasks';

    protected $guarded = ['id'];

    protected $casts = [
        'planned_on' => 'date',
        'actual_on' => 'date',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function order()
    {
        return $this->belongsTo(\App\Models\Order\Order::class, 'order_id');
    }

    public function taTemplateTask()
    {
        return $this->belongsTo(\App\Models\Merchandising\TaTemplateTask::class, 'ta_template_task_id');
    }

    public function responsible()
    {
        return $this->belongsTo(\App\Models\HR\Employee::class, 'responsible_id');
    }

    public function delayReason()
    {
        return $this->belongsTo(\App\Models\Merchandising\DelayReason::class, 'delay_reason_id');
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
