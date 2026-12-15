<?php

namespace App\Models\Order;

use App\Models\Account\OrderPayment;
use App\Models\User;
use App\Models\Admin;
use App\Models\HR\Employee;
use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use \App\Traits\ComparesNumericStrings;

    use \App\Traits\JournalisesDocument;

    use Searchable;

    protected $guarded = [];

    protected $casts = ['terms' => 'array', 'challan_terms' => 'array'];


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

    /** The quotation this order was created from, if any. */
    /**
     * A payment has been received on this order, so its customer, date, lines
     * and totals are fixed. A mistake is corrected with a sales return, or by
     * removing the payment first.
     *
     * A customer's due payment does not lock: it names no order, and its share
     * is worked out again after every change (App\Lib\CustomerBalance).
     */
    public function isLocked(): bool
    {
        // SAL-02: a return keeps the figures of the day it was made, so the price, discount, VAT and
        // quantities underneath it are fixed as well. Correct it with a further return, or remove the return.
        return $this->exists && ($this->orderpayments()->exists() || $this->orderreturn()->exists());
    }

    /** Why isLocked() is true: the payment wording wins when both apply. */
    public function lockedMessage(): string
    {
        return $this->orderpayments()->exists() ? self::LOCKED_MESSAGE : self::RETURN_LOCKED_MESSAGE;
    }

    public const RETURN_LOCKED_MESSAGE = 'A sales return is recorded against this order, so its customer, date, items and amounts are locked. Remove the return first.';

    public const LOCKED_MESSAGE = 'A payment is recorded against this order, so its customer, date, items and amounts are locked. Use a sales return, or remove the payment first.';

    public function quotation()
    {
        return $this->belongsTo(Quotation::class, 'quotation_id');
    }

    public function orderdetail()
    {
        return $this->hasMany(OrderDetail::class);
    }

    public function orderpayments()
    {
        return $this->hasMany(OrderPayment::class,'order_id');
    }

    public function orderreturn()
    {
        return $this->hasMany(OrderReturn::class,'order_id');
    }



    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    /**
     * Orders that count as sales in the sales-side reports.
     *
     * Same rule as the books (App\Lib\DocumentJournal::orderInvoice(), App\Lib\ProfitLoss):
     * with Finance setting finance.order_sales on "export" (the default) an order
     * is the buyer's order, earned through commercial invoices and commission, so
     * no order is a sale; on "order" every order is, as before.
     */
    public function scopeCountedAsSales($query)
    {
        return $query->when(! \App\Support\Finance::ordersPostSales(), fn ($q) => $q->whereRaw('1 = 0'));
    }

    public function customer()
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function reference()
    {
        return $this->belongsTo(Employee::class, 'reference_id');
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

    public function paidamount($id)
    {
         // advance sum
         // less sum
         // payment sum

        $advanceamount  = OrderPayment::where('order_id', $id)->sum('advance_amount');
        $lessamount     = OrderPayment::where('order_id', $id)->sum('less_amount');
        $paymentamount  = OrderPayment::where('order_id',$id)->sum('amount');

        return $advanceamount + $lessamount + $paymentamount;
    }
}
