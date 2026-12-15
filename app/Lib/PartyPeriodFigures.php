<?php

namespace App\Lib;

use App\Models\Account\CustomerDuePayment;
use App\Models\Account\OrderPayment;
use App\Models\Account\OrderReturnPayment;
use App\Models\Account\OrderSupplierPayment;
use App\Models\Account\PurchaseReturnPayment;
use App\Models\Account\Settlement;
use App\Models\Account\SupplierDuePayment;
use App\Models\Order\Order;
use App\Models\Order\OrderReturn;
use App\Models\Order\PurchaseReturn;
use App\Models\Order\Purchse;
use App\Traits\ProcessByDate;

/**
 * The customer/supplier report's per-contact figures for ONE period, worked out for every contact at once
 * (PERF-02): a fixed handful of grouped SUM queries over the contact ids instead of about fifteen queries per contact.
 *
 * This is NOT a running balance. It reproduces, figure for figure, what `CustomerSupplierController` computed one
 * contact at a time — the period's own movements plus `users.opening` — so it deliberately does not use
 * `User::receivableMapFor()` / `payableMapFor()`, which are the balance as of today:
 *
 *  - Everything that has a business date is limited with `wherePeriod()` (`date`, else `created_at`).
 *  - Order returns and purchase returns have none and are limited on `created_at`.
 *  - The report's "opening balance" column shows `users.opening` only if the person was CREATED inside the window
 *    (a long-standing quirk, kept), while the due figure always adds `users.opening` in full.
 *  - Customers get the customer formula (CustomerCalculateTrait::calculateTotalDue), suppliers the supplier one
 *    (SupplierCalculationTrait::calculateTotalPurchaseDue); every contact still gets all six figures.
 *
 * The arithmetic is kept in the same order as the traits so the result is identical, not merely close.
 * `verify_party_period_figures.php` checks it against the per-contact traits.
 */
class PartyPeriodFigures
{
    use ProcessByDate;

    /** Ids per whereIn() list; the query count stays constant for any realistic number of contacts. */
    private const CHUNK = 5000;

    /** Amount plus advance, for a payment that settles an order. */
    private const PAID = 'amount + advance_amount';

    /**
     * @param  iterable<\App\Models\User>  $contacts
     * @param  string  $from  window start for the six figures ("Y-m-d 00:00:00")
     * @param  string  $to    window end ("Y-m-d 23:59:59")
     * @param  string|null  $dueFrom  window the due figure uses; the report's traits read it from the request
     *                                when the controller is built, so it can only differ if the request changed.
     * @return array<int, array{total_purchase: float, total_purchase_return: float, total_sale: float, total_sale_return: float, opening_balance: float, total_due: float|int}>
     */
    public static function for(iterable $contacts, string $from, string $to, ?string $dueFrom = null, ?string $dueTo = null): array
    {
        return (new self())->compute($contacts, $from, $to, $dueFrom ?? $from, $dueTo ?? $to);
    }

    public function compute(iterable $contacts, string $from, string $to, string $dueFrom, string $dueTo): array
    {
        $users = [];
        foreach ($contacts as $user) {
            $users[(int) $user->id] = $user;
        }

        $out = [];
        foreach (array_chunk(array_keys($users), self::CHUNK) as $ids) {
            $out += $this->chunk($users, $ids, $from, $to, $dueFrom, $dueTo);
        }

        return $out;
    }

    private function chunk(array $users, array $ids, string $from, string $to, string $dueFrom, string $dueTo): array
    {
        // The six figures, over the report window.
        $purchase       = $this->sums(Purchse::class, 'supplier_id', 'totalamount', $ids, $from, $to);
        $purchaseReturn = $this->sums(PurchaseReturn::class, 'supplier_id', 'amount', $ids, $from, $to, 'created_at');
        $sale           = $this->sums(Order::class, 'customer_id', 'totalamount', $ids, $from, $to);
        $saleReturn     = $this->sums(OrderReturn::class, 'customer_id', 'totalamount', $ids, $from, $to, 'created_at');

        // The due figure, over the window the traits hold (normally the same one).
        $same = $dueFrom === $from && $dueTo === $to;

        $dSale     = $same ? $sale : $this->sums(Order::class, 'customer_id', 'totalamount', $ids, $dueFrom, $dueTo);
        $dRetOrder = $same ? $saleReturn : $this->sums(OrderReturn::class, 'customer_id', 'totalamount', $ids, $dueFrom, $dueTo, 'created_at');
        $dPurchase = $same ? $purchase : $this->sums(Purchse::class, 'supplier_id', 'totalamount', $ids, $dueFrom, $dueTo);
        $dRetPurch = $same ? $purchaseReturn : $this->sums(PurchaseReturn::class, 'supplier_id', 'amount', $ids, $dueFrom, $dueTo, 'created_at');

        // Customer side. An order payment with no order (order_id 0) is an advance, counted by the due-payment path.
        $orderPaid   = $this->sums(OrderPayment::class, 'customer_id', self::PAID, $ids, $dueFrom, $dueTo, 'date', [['order_id', '!=', 0]]);
        $lessAmount  = $this->sums(OrderPayment::class, 'customer_id', 'less_amount', $ids, $dueFrom, $dueTo);
        $refunded    = $this->sums(OrderReturnPayment::class, 'customer_id', 'amount', $ids, $dueFrom, $dueTo);
        $dueReceived = $this->sums(CustomerDuePayment::class, 'customer_id', 'total_amount', $ids, $dueFrom, $dueTo);

        // Supplier side.
        $paid        = $this->sums(OrderSupplierPayment::class, 'supplier_id', 'amount', $ids, $dueFrom, $dueTo);
        $paidAdvance = $this->sums(OrderSupplierPayment::class, 'supplier_id', 'advance_amount', $ids, $dueFrom, $dueTo);
        $paidLess    = $this->sums(OrderSupplierPayment::class, 'supplier_id', 'less_amount', $ids, $dueFrom, $dueTo);
        $supDue      = $this->sums(SupplierDuePayment::class, 'supplier_id', 'amount', $ids, $dueFrom, $dueTo);
        $retPayment  = $this->sums(PurchaseReturnPayment::class, 'supplier_id', 'amount', $ids, $dueFrom, $dueTo);

        // Settlements are keyed by user, whichever side the user is on: Plus and Minus.
        $plus  = $this->sums(Settlement::class, 'user_id', 'amount', $ids, $dueFrom, $dueTo, 'date', [['type', '=', 'Plus']]);
        $minus = $this->sums(Settlement::class, 'user_id', 'amount', $ids, $dueFrom, $dueTo, 'date', [['type', '=', 'Minus']]);

        $result = [];
        foreach ($ids as $id) {
            $user    = $users[$id];
            $opening = (float) ($user->opening ?? 0);

            // A buyer takes orders like a customer. Anyone else a purchase was written to (a factory on an old
            // purchase) owes and is owed like a supplier; parties with neither simply come out at zero.
            if (in_array($user->type, ['customer', 'buyer'], true)) {
                $due = ((float) ($dSale[$id] ?? 0) + $opening)
                    - ((float) ($orderPaid[$id] ?? 0) + (float) ($lessAmount[$id] ?? 0) + (float) ($dRetOrder[$id] ?? 0))
                    + (float) ($refunded[$id] ?? 0)
                    - (float) ($dueReceived[$id] ?? 0)
                    - ((float) ($plus[$id] ?? 0) - (float) ($minus[$id] ?? 0));
            } elseif ($user->type === 'supplier' || isset($dPurchase[$id]) || isset($paid[$id])) {
                $due = round(
                      $opening
                    + (float) ($dPurchase[$id] ?? 0)
                    - (float) ($paid[$id] ?? 0)
                    - (float) ($paidAdvance[$id] ?? 0)
                    - (float) ($paidLess[$id] ?? 0)
                    - (float) ($supDue[$id] ?? 0)
                    - (float) ($dRetPurch[$id] ?? 0)
                    + (float) ($retPayment[$id] ?? 0)
                    - (float) ($minus[$id] ?? 0)
                    + (float) ($plus[$id] ?? 0)
                , 2);
            } else {
                $due = 0;
            }

            // The opening figure shows only for someone created inside the window.
            $created = $user->getRawOriginal('created_at');
            $showsOpening = $created !== null && $created >= $from && $created <= $to;

            $result[$id] = [
                'total_purchase'        => (float) ($purchase[$id] ?? 0),
                'total_purchase_return' => (float) ($purchaseReturn[$id] ?? 0),
                'total_sale'            => (float) ($sale[$id] ?? 0),
                'total_sale_return'     => (float) ($saleReturn[$id] ?? 0),
                'opening_balance'       => $showsOpening ? (float) ($user->opening ?? 0) : 0.0,
                'total_due'             => $due,
            ];
        }

        return $result;
    }

    /**
     * SUM of one column (or self::PAID) per $key over the window, one query. `$expression` and `$key` are constants
     * written in this class, never input; an unknown expression throws. `$column` is the date column handed to wherePeriod() (or 'created_at' for returns).
     *
     * @return array<int, string>  id => sum, only for ids that have rows
     */
    private function sums(string $model, string $key, string $expression, array $ids, string $from, string $to, string $column = 'date', array $where = []): array
    {
        $query = $model::query()->whereIn($key, $ids);

        // An order counts as a sale only where the books count it as one (Order::scopeCountedAsSales()).
        if ($model === Order::class) {
            $query->countedAsSales();
        }

        // A payment to a factory for an export order (factory payable / factory PO) is not a payment against an old purchase.
        if ($model === OrderSupplierPayment::class) {
            $query->whereNull('factory_payable_id')->whereNull('factory_po_id');
        }

        foreach ($where as [$col, $op, $val]) {
            $query->where($col, $op, $val);
        }

        $query = $column === 'created_at'
            ? $query->whereBetween('created_at', [$from, $to])
            : $this->wherePeriod($query, $from, $to, $column);

        // Each aggregate is a literal, chosen by name: nothing is ever written into the SQL from a variable.
        $query = match ($expression) {
            'totalamount'    => $query->selectRaw('SUM(`totalamount`) as party_sum'),
            'amount'         => $query->selectRaw('SUM(`amount`) as party_sum'),
            'advance_amount' => $query->selectRaw('SUM(`advance_amount`) as party_sum'),
            'less_amount'    => $query->selectRaw('SUM(`less_amount`) as party_sum'),
            'total_amount'   => $query->selectRaw('SUM(`total_amount`) as party_sum'),
            self::PAID       => $query->selectRaw('SUM(COALESCE(`amount`, 0) + COALESCE(`advance_amount`, 0)) as party_sum'),
        };

        return $query->addSelect($key.' as party_id')
            ->groupBy($key)
            ->pluck('party_sum', 'party_id')
            ->all();
    }
}
