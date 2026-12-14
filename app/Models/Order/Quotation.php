<?php

namespace App\Models\Order;

use App\Models\User;
use App\Models\Admin;
use App\Traits\Searchable;
use App\Models\Order\QuotationDetail;
use Illuminate\Database\Eloquent\Model;

class Quotation extends Model
{
    use \App\Traits\ComparesNumericStrings;

    use Searchable;

    protected $guarded = [];

    protected $casts = ['terms' => 'array'];

    /**
     * `previous_due` is what the customer owed when this was raised;
     * `total_due` is that plus this document. Both are a record of that moment:
     * later payments do not touch them.
     */
    protected static function booted(): void
    {
        static::saving(function (self $document) {
            if ($document->previous_due !== null) {
                $document->total_due = round((float) $document->previous_due + (float) $document->totalamount, 2);
            }
        });
    }

    public function customer()
    {
        return $this->belongsTo(User::class, 'customer_id');
    }
    /** Sale orders created from this quotation. */
    public function orders()
    {
        return $this->hasMany(Order::class, 'quotation_id');
    }

    public function quotationdetail()
    {
        return $this->hasMany(QuotationDetail::class);
    }
    /** The employee who submitted this, when it came from the employee panel. */
    public function employee()
    {
        return $this->belongsTo(\App\Models\HR\Employee::class, 'employee_id');
    }

    /** The admin who approved or rejected it. */
    public function approvedby()
    {
        return $this->belongsTo(Admin::class, 'approved_id');
    }

    /** Approved documents only — what the reports and conversions should see. */
    public function scopeApproved($query)
    {
        return $query->where('approval_status', 'Approved');
    }

    public function scopePendingApproval($query)
    {
        return $query->where('approval_status', 'Pending');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function entryuser()
    {
        return $this->belongsTo(Admin::class, 'entry_id');
    }

    public function edituser()
    {
        return $this->belongsTo(Admin::class, 'edit_id');
    }

    public function deleteuser()
    {
        return $this->belongsTo(Admin::class, 'deleted_id');
    }
}
