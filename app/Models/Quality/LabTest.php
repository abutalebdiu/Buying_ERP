<?php

namespace App\Models\Quality;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LabTest extends Model
{
    use Searchable, SoftDeletes;

    protected $table = 'lab_tests';

    protected $guarded = ['id'];

    protected $casts = [
        'sent_on' => 'date',
        'result_on' => 'date',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function order()
    {
        return $this->belongsTo(\App\Models\Order\Order::class, 'order_id');
    }

    public function style()
    {
        return $this->belongsTo(\App\Models\Sample\Style::class, 'style_id');
    }

    public function lab()
    {
        return $this->belongsTo(\App\Models\User::class, 'lab_id');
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
