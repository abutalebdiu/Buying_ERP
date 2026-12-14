<?php

namespace App\Models\Merchandising;

use App\Models\Admin;
use App\Models\Order\Order;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** One change to a confirmed order: what it was, what it became, why, and who approved it. */
class OrderRevision extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = ['before' => 'array', 'after' => 'array'];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function entryuser()
    {
        return $this->belongsTo(Admin::class, 'entry_id');
    }

    public function approver()
    {
        return $this->belongsTo(Admin::class, 'approved_by');
    }
}
