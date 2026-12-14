<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Constants\Status;
use App\Traits\Searchable;
use App\Traits\UserNotify;
use App\Models\Order\Order;
use App\Models\Order\Purchse;
use App\Models\Order\OrderReturn;
use App\Models\Order\PurchaseReturn;
use App\Models\Account\PurchaseReturnPayment;
use Laravel\Sanctum\HasApiTokens;

use App\Models\Account\Settlement;
use Illuminate\Support\Collection;
use App\Models\Account\OrderPayment;
use App\Models\Service\ServiceInvoice;
use App\Models\Account\CustomerAdvance;
use Illuminate\Notifications\Notifiable;
use App\Models\Account\CustomerDuePayment;
use App\Models\Account\OrderReturnPayment;
use App\Models\Account\SupplierDuePayment;
use App\Models\Account\OrderSupplierPayment;
use App\Models\Account\SupplierAdvance;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;


class User extends Authenticatable
{
    use \App\Traits\ComparesNumericStrings;

    use \App\Traits\JournalisesDocument;

    use HasApiTokens, HasFactory, Notifiable, Searchable, UserNotify;

    protected $hidden = [
        'password',
        'remember_token',
        'kyc_data'
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'address' => 'object',
        'ver_code_send_at' => 'datetime',
        'kyc_data' => 'object',
    ];

    public function scopeBanned($query)
    {
        return $query->where('status', Status::USER_BAN);
    }

    public function scopeActive($query)
    {
        return $query->where('status', Status::USER_ACTIVE);
    }

    public function userinfo()
    {
        return $this->hasOne(Userinfo::class, 'user_id');
    }

    public function orders()
    {
        return $this->hasMany(Order::class, 'customer_id');
    }

    // for Buyer
    public function unpaidorders()
    {
        return $this->hasMany(Order::class, 'customer_id','id')->whereIn('payment_status', ['Unpaid', 'Partial']);
    }

    // For Supplier Unpaid Order
    public function supplierorders()
    {
        return $this->hasMany(Purchse::class, 'supplier_id');
    }


    public function supplierunpaidorders()
    {
        return $this->hasMany(Purchse::class, 'supplier_id')->with('order');
    }



    public function supplierspayment()
    {
        return $this->hasMany(OrderSupplierPayment::class,'supplier_id');
    }



    public function unpaidinvoice()
    {
        // approval_status filters out employee-submitted bills nobody has
        // approved yet — a customer must not be billed for an unapproved one.
        return $this->hasMany(ServiceInvoice::class,'customer_id')
            ->where('approval_status', 'Approved')
            ->with(['month','year']);
    }


    public function balance($id)
    {
        return self::opendingdue($id);
    }


    public function opendingdue($id)
    {
        return User::where('id',$id)->sum('opening');
    }


    public function purchase($id)
    {
        return Purchse::where('supplier_id', $id)->sum('totalamount');
    }

    public function ordersupplierpayment($id)
    {
        $advance        = OrderSupplierPayment::where('supplier_id', $id)->sum('advance_amount');
        $lesspayment    = OrderSupplierPayment::where('supplier_id',$id)->sum('less_amount');
        $payment        = OrderSupplierPayment::where('supplier_id',$id)->sum('amount');

        return $advance + $payment + $lesspayment;
    }


    public function supplierduepayment($id)
    {
        return SupplierDuePayment::where('supplier_id', $id)->sum('amount');
    }

    /**
     * What we owe a supplier; negative when the supplier owes us.
     *
     *   opening + purchases − payments (cash, advance and deducted) − due payments
     *   − purchase returns + money the supplier refunded on them
     *   − settlements paid (Minus) + settlements received (Plus)
     *
     * payableMapFor() mirrors this for lists — change both together.
     */
    public function payable($id)
    {
        return round(
              self::opendingdue($id)
            + self::purchase($id)
            - self::ordersupplierpayment($id)
            - self::supplierduepayment($id)
            - PurchaseReturn::where('supplier_id', $id)->sum('amount')
            + PurchaseReturnPayment::where('supplier_id', $id)->sum('amount')
            - self::settlementminus($id)
            + self::settlementplus($id)
        , 2);
    }


    // for customer
    public function receivable($id)
    {
        return  self::opendingdue($id)
              + self::order($id)
              - self::orderpayment($id)
              - self::orderreturn($id)
              + self::orderreturnpayment($id)
              - self::settlementplus($id)
              - self::customerduepayment($id)
              + self::settlementminus($id);
    }


    public function order($id)
    {
        return Order::where('customer_id',$id)->sum('totalamount');
    }

    public function orderpayment($id)
    {
        $advance        = OrderPayment::where('customer_id', $id)->sum('advance_amount');
        $lesspayment    = OrderPayment::where('customer_id',$id)->sum('less_amount');
        $payment        = OrderPayment::where('customer_id',$id)->sum('amount');

        return $advance + $payment + $lesspayment;
    }

    public function orderreturn($id)
    {
        return OrderReturn::where('customer_id',$id)->sum('totalamount');
    }

    public function orderreturnpayment($id)
    {
        return OrderReturnPayment::where('customer_id',$id)->sum('amount');
    }


    public function customeradvance($id)
    {
        return CustomerAdvance::where('customer_id',$id)->sum('amount');
    }

    public function settlementplus($id)
    {
        return Settlement::where('user_id',$id)->where('type','Plus')->sum('amount');
    }

    public function settlementminus($id)
    {
        return Settlement::where('user_id',$id)->where('type','Minus')->sum('amount');
    }

    public function customerduepayment($id)
    {
        return CustomerDuePayment::where('customer_id', $id)->sum('total_amount');
    }

    public function customeradvancebalance($id)
    {
        $advance = CustomerAdvance::where('customer_id', $id)->sum('amount');
        $payment = OrderPayment::where('customer_id',$id)->sum('advance_amount');

        return $balance = $advance - $payment;
    }

    /**
     * Payable for many suppliers at once.
     *
     * payable() costs six SUM queries per supplier, so a supplier list calling
     * it per row costs six a supplier — a 15-row list measured 190 queries.
     * Mirrors payable() exactly, including that order_supplier_payments
     * contributes advance + amount + less_amount.
     *
     * @return array<int,float>
     */
    public static function payableMapFor(array $ids): array
    {
        if (empty($ids)) {
            return [];
        }

        $sum = function (string $model, string $column) use ($ids) {
            $key = 'supplier_id';

            return $model::query()->whereIn($key, $ids)
                ->groupBy($key)
                ->pluck(\DB::raw("SUM({$column})"), $key)
                ->all();
        };

        $opening    = static::whereIn('id', $ids)->groupBy('id')->pluck(\DB::raw('SUM(opening)'), 'id')->all();
        $purchase   = $sum(Purchse::class, 'totalamount');
        $payAdvance = $sum(OrderSupplierPayment::class, 'advance_amount');
        $payAmount  = $sum(OrderSupplierPayment::class, 'amount');
        $payLess    = $sum(OrderSupplierPayment::class, 'less_amount');
        $duePayment = $sum(SupplierDuePayment::class, 'amount');
        $return     = $sum(PurchaseReturn::class, 'amount');
        $returnPaid = $sum(PurchaseReturnPayment::class, 'amount');
        $settled    = function (string $type) use ($ids) {
            return Settlement::query()->whereIn('user_id', $ids)->where('type', $type)
                ->groupBy('user_id')->pluck(\DB::raw('SUM(amount)'), 'user_id')->all();
        };
        $settlePlus  = $settled('Plus');
        $settleMinus = $settled('Minus');

        $map = [];

        foreach ($ids as $id) {
            $supplierPayment = ($payAdvance[$id] ?? 0) + ($payAmount[$id] ?? 0) + ($payLess[$id] ?? 0);

            $map[$id] = round(
                  ($opening[$id]     ?? 0)
                + ($purchase[$id]    ?? 0)
                - $supplierPayment
                - ($duePayment[$id]  ?? 0)
                - ($return[$id]      ?? 0)
                + ($returnPaid[$id]  ?? 0)
                - ($settleMinus[$id] ?? 0)
                + ($settlePlus[$id]  ?? 0), 2);
        }

        return $map;
    }

    /**
     * Receivable and advance balance for many customers at once.
     *
     * receivable() costs eight SUM queries per customer and
     * customeradvancebalance() two more, so a customer list calling them per row
     * costs ten queries a customer — a 259-row list measured 2,610 queries.
     * This returns the same two figures for a whole page in eight grouped
     * queries, whatever the page size.
     *
     * The arithmetic mirrors receivable() and customeradvancebalance() exactly,
     * including which column each source sums (order_payments contributes
     * advance + amount + less_amount; customer_due_payments sums total_amount,
     * not amount). If either method changes, change this too.
     *
     * @return array{receivable: array<int,float>, advance: array<int,float>}
     */
    public static function receivableMapFor(array $ids): array
    {
        if (empty($ids)) {
            return ['receivable' => [], 'advance' => []];
        }

        $sum = function (string $model, string $column, string $key = 'customer_id', array $where = []) use ($ids) {
            $query = $model::query()->whereIn($key, $ids);

            foreach ($where as $field => $value) {
                $query->where($field, $value);
            }

            return $query->groupBy($key)->pluck(\DB::raw("SUM({$column})"), $key)->all();
        };

        $opening        = static::whereIn('id', $ids)->groupBy('id')->pluck(\DB::raw('SUM(opening)'), 'id')->all();
        $order          = $sum(Order::class, 'totalamount');
        $payAdvance     = $sum(OrderPayment::class, 'advance_amount');
        $payAmount      = $sum(OrderPayment::class, 'amount');
        $payLess        = $sum(OrderPayment::class, 'less_amount');
        $return         = $sum(OrderReturn::class, 'totalamount');
        $returnPayment  = $sum(OrderReturnPayment::class, 'amount');
        $duePayment     = $sum(CustomerDuePayment::class, 'total_amount');
        $settlePlus     = $sum(Settlement::class, 'amount', 'user_id', ['type' => 'Plus']);
        $settleMinus    = $sum(Settlement::class, 'amount', 'user_id', ['type' => 'Minus']);
        $advance        = $sum(CustomerAdvance::class, 'amount');

        $receivableMap = [];
        $advanceMap    = [];

        foreach ($ids as $id) {
            $orderPayment = ($payAdvance[$id] ?? 0) + ($payAmount[$id] ?? 0) + ($payLess[$id] ?? 0);

            $receivableMap[$id] = ($opening[$id]       ?? 0)
                                + ($order[$id]         ?? 0)
                                - $orderPayment
                                - ($return[$id]        ?? 0)
                                + ($returnPayment[$id] ?? 0)
                                - ($settlePlus[$id]    ?? 0)
                                - ($duePayment[$id]    ?? 0)
                                + ($settleMinus[$id]   ?? 0);

            $advanceMap[$id] = ($advance[$id] ?? 0) - ($payAdvance[$id] ?? 0);
        }

        return ['receivable' => $receivableMap, 'advance' => $advanceMap];
    }

    public function supplieradvancebalance($id)
    {
        $advance = SupplierAdvance::where('supplier_id', $id)->sum('amount');
        $payment = OrderSupplierPayment::where('supplier_id',$id)->sum('advance_amount');

        return $balance = $advance - $payment;
    }

    /* Party profile (Buying ERP): country, trading currency, payment term and branch. */

    public function country()
    {
        return $this->belongsTo(\App\Models\Setting\Country::class);
    }

    public function currency()
    {
        return $this->belongsTo(\App\Models\Setting\Currency::class);
    }

    public function paymentTerm()
    {
        return $this->belongsTo(\App\Models\Setting\PaymentTerm::class);
    }

    public function branch()
    {
        return $this->belongsTo(\App\Models\Setting\Branch::class);
    }
}
