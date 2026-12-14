<?php

namespace App\Models\Crm;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BuyerVisit extends Model
{
    use Searchable, SoftDeletes;

    protected $table = 'buyer_visits';

    protected $guarded = ['id'];

    protected $casts = [
        'arrive_on' => 'date',
        'leave_on' => 'date',
        'recoverable' => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function buyer()
    {
        return $this->belongsTo(\App\Models\User::class, 'buyer_id');
    }

    public function host()
    {
        return $this->belongsTo(\App\Models\HR\Employee::class, 'host_id');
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
