<?php

namespace App\Models\Service;

use App\Models\User;
use App\Models\Admin;
use App\Traits\Searchable;
use App\Models\Setting\Year;
use App\Models\Setting\Month;
use Illuminate\Database\Eloquent\Model;

class ServiceInvoice extends Model
{
    use \App\Traits\ComparesNumericStrings;

    use \App\Traits\JournalisesDocument;

    protected static function booted(): void
    {
        // A bill raised with no payments still owes its whole total. Without
        // this a new bill saved with service_due at its default of 0 looked
        // settled the moment it was created.
        static::saved(fn ($invoice) => \App\Lib\ServiceBalance::refresh($invoice));
    }

    /**
     * What the customer is billed — the one way to read it.
     *
     * `totalamount` arrived with Step 1 of the service plan; a bill raised
     * before that holds 0.00 there and its whole charge in `amount`. Reading
     * `$invoice->totalamount ?: $invoice->amount` does NOT cover that: the
     * decimal column comes back as the string "0.00", which PHP counts as
     * truthy, so the fallback never fires and the bill is valued at nothing.
     * That is exactly how `DocumentJournal` and `ProfitLoss` came to disagree.
     *
     * SQL does the same with `COALESCE(NULLIF(totalamount, 0), amount)`;
     * `billedExpression()` is that string, so the two can never drift.
     */
    public function billed(): float
    {
        $total = round((float) $this->totalamount, 2);

        return $total > 0 ? $total : round((float) $this->amount, 2);
    }

    /** billed(), for a query that has to sum it in the database. */
    public static function billedExpression(string $prefix = ''): string
    {
        return "COALESCE(NULLIF({$prefix}totalamount, 0), {$prefix}amount, 0)";
    }

    /** The employee who submitted this, when it came from the employee panel. */
    public function employee()
    {
        return $this->belongsTo(\App\Models\HR\Employee::class, 'employee_id');
    }

    /** The admin who approved or rejected it. */
    public function approvedby()
    {
        return $this->belongsTo(\App\Models\Admin::class, 'approved_id');
    }

    /** Approved documents only — what reports and downstream actions should see. */
    public function scopeApproved($query)
    {
        return $query->where('approval_status', 'Approved');
    }

    public function scopePendingApproval($query)
    {
        return $query->where('approval_status', 'Pending');
    }

    use Searchable;

    protected $guarded = [];

    public function scopeActive($query)
    {
        return $query->whereIn('status', ['Generated','Paid','Canceled']);
    }

    public function customer()
    {
        return $this->belongsTo(User::class,'customer_id');
    }

    public function month()
    {
        return $this->belongsTo(Month::class,'month_id');
    }

    public function year()
    {
        return $this->belongsTo(Year::class,'year_id');
    }

    public function serviceinvoicepayment()
    {
        return $this->hasMany(ServiceInvoicePayment::class,'service_invoice_id');
    }

    /** The same rows, under the name the newer code reads them by. */
    public function payments()
    {
        return $this->hasMany(ServiceInvoicePayment::class, 'service_invoice_id');
    }

    public function entryuser()
    {
        return $this->belongsTo(Admin::class,'entry_id');
    }

    public function edituser()
    {
        return $this->belongsTo(Admin::class,'edit_id');
    }

    public function deleteuser()
    {
        return $this->belongsTo(Admin::class,'deleted_id');
    }

    public function paidAmount(?int $except = null): float
    {
        return round((float) $this->serviceinvoicepayment()->when($except, fn ($q) => $q->where('id', '!=', $except))->sum('amount'), 2);
    }

    /**
     * Kept for callers that predate the money columns.
     *
     * `App\Lib\ServiceBalance` is the real authority now — it understands
     * tax withheld at source, which this never did — so this defers to it.
     */
    public function refreshStatus(): void
    {
        $figures = \App\Lib\ServiceBalance::refresh($this);

        $this->update(['status' => $figures['settled'] <= 0
            ? 'Generated'
            : ($figures['due'] <= 0.009 ? 'Paid' : 'Partial')]);
    }
}
