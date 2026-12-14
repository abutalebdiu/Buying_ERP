<?php

namespace App\Models\Sourcing;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductionUpdate extends Model
{
    use Searchable, SoftDeletes;

    protected $table = 'production_updates';

    protected $guarded = ['id'];

    protected $casts = [
        'report_on' => 'date',
        'qty' => 'decimal:3',
        'defect_qty' => 'decimal:3',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function order()
    {
        return $this->belongsTo(\App\Models\Order\Order::class, 'order_id');
    }

    public function factory()
    {
        return $this->belongsTo(\App\Models\User::class, 'factory_id');
    }

    public function color()
    {
        return $this->belongsTo(\App\Models\Sample\Color::class, 'color_id');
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
