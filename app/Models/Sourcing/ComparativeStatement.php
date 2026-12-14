<?php

namespace App\Models\Sourcing;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ComparativeStatement extends Model
{
    use Searchable, SoftDeletes, \App\Traits\SourcingApproval;

    protected $table = 'comparative_statements';

    protected $guarded = ['id'];

    protected $casts = [
        'approved_at' => 'datetime',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function rfq()
    {
        return $this->belongsTo(\App\Models\Sourcing\Rfq::class, 'rfq_id');
    }

    public function selectedQuote()
    {
        return $this->belongsTo(\App\Models\Sourcing\RfqQuote::class, 'selected_quote_id');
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
