<?php

namespace App\Models\Inventory;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class InvoiceMatch extends Model
{
    use Searchable, SoftDeletes, \App\Traits\InvoiceMatchCalc;

    protected $table = 'invoice_matches';

    protected $guarded = ['id'];

    protected $casts = [
        'bill_on' => 'date',
        'bill_amount' => 'decimal:4',
        'grn_value' => 'decimal:4',
        'difference' => 'decimal:4',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function purchase()
    {
        return $this->belongsTo(\App\Models\Order\Purchse::class, 'purchase_id');
    }

    public function grn()
    {
        return $this->belongsTo(\App\Models\Inventory\Grn::class, 'grn_id');
    }

    public function matchedBy()
    {
        return $this->belongsTo(\App\Models\Admin::class, 'matched_by');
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
