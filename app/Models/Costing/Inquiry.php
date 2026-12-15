<?php

namespace App\Models\Costing;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Inquiry extends Model
{
    use Searchable, SoftDeletes;

    protected $table = 'inquiries';

    protected $guarded = ['id'];

    protected $casts = [
        'received_on' => 'date',
        'due_on' => 'date',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function buyer()
    {
        return $this->belongsTo(\App\Models\User::class, 'buyer_id');
    }

    public function websiteLead()
    {
        return $this->belongsTo(\App\Models\Website\WebsiteLead::class, 'website_lead_id');
    }

    public function season()
    {
        return $this->belongsTo(\App\Models\Setting\Season::class, 'season_id');
    }

    public function merchandiser()
    {
        return $this->belongsTo(\App\Models\HR\Employee::class, 'merchandiser_id');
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
