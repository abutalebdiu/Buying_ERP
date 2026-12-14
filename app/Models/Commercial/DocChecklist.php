<?php

namespace App\Models\Commercial;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DocChecklist extends Model
{
    use Searchable, SoftDeletes;

    protected $table = 'doc_checklists';

    protected $guarded = ['id'];

    protected $casts = [
        'required' => 'boolean',
        'ready_on' => 'date',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function shipment()
    {
        return $this->belongsTo(\App\Models\Commercial\Shipment::class, 'shipment_id');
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
