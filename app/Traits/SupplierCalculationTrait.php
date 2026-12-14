<?php

namespace App\Traits;

use App\Models\Account\OrderSupplierPayment;
use App\Models\Order\Purchse;
use App\Models\Order\PurchaseReturn;
use App\Models\User;
use App\Models\Account\SupplierAdvance;

trait SupplierCalculationTrait
{
    use ProcessByDate;

    public $from;
    public $to;

    public function __construct()
    {
        [$this->from, $this->to] = $this->processByDateRange(request());
    }

    public function getSupplierDue($request, $id)
    {
        // calculateTotalDue() belongs to CustomerCalculateTrait. Where both
        // traits are mixed into one report, this resolved to the customer
        // formula — orders and order payments — and reported a customer-shaped
        // due for every supplier. The purchase-side figure is the right one.
        return $this->calculateTotalPurchaseDue($id);
    }

    private function getSupplier($id)
    {
        return User::findOrFail($id);
    }

    private function getTransactionHistories($id)
    {
        return $this->wherePeriod(\App\Models\Account\TransactionHistory::query(), $this->from, $this->to)
            ->where('client_id', $id)
            ->orderBy('id', 'desc')
            ->paginate(getPaginate());
    }

    private function getTotalPurchses($id)
    {
        return $this->wherePeriod(Purchse::query(), $this->from, $this->to)
            ->where('supplier_id', $id)
            ->count();
    }

    private function getTotalPurchseAmount($id)
    {
        return $this->wherePeriod(Purchse::query(), $this->from, $this->to)
            ->where('supplier_id', $id)
            ->sum('totalamount');
    }

    private function getPayable($id)
    {
        $totalAmount = $this->getSupplier($id)->opening;
        return $totalAmount ?? 0;
    }

    private function getOrderSupplierPayment($id)
    {
        return $this->wherePeriod(OrderSupplierPayment::query(), $this->from, $this->to)
            ->where('supplier_id', $id)
            ->sum('amount');
    }

    private function getTotalPurchesReturns($id)
    {
        // A return has no business date of its own; it counts when it was entered (as ProfitLoss does).
        return PurchaseReturn::whereBetween('created_at', [$this->from, $this->to])
            ->where('supplier_id', $id)
            ->sum('amount');
    }

    private function getAdvance($id)
    {
        return $this->wherePeriod(SupplierAdvance::query(), $this->from, $this->to)
            ->where('supplier_id', $id)
            ->sum('amount');
    }

    private function usedAdvance($id)
    {
        return $this->wherePeriod(SupplierAdvance::query(), $this->from, $this->to)
            ->where('supplier_id', $id)
            ->sum('used_amount');
    }

    /** User::payable() restricted to the report's date window. */
    private function calculateTotalPurchaseDue($id)
    {
        // Every one of these has a business date except a return, which counts when it was entered.
        $sum = fn (string $model, string $column, string $key = 'supplier_id', array $where = []) => (float) $this->wherePeriod(
                $model::query(), $this->from, $this->to, $model === PurchaseReturn::class ? 'created_at' : 'date'
            )
            ->where($key, $id)
            ->where($where)
            ->sum($column);

        return round(
              (float) $this->getPayable($id)
            + $sum(Purchse::class, 'totalamount')
            - $sum(OrderSupplierPayment::class, 'amount')
            - $sum(OrderSupplierPayment::class, 'advance_amount')
            - $sum(OrderSupplierPayment::class, 'less_amount')
            - $sum(\App\Models\Account\SupplierDuePayment::class, 'amount')
            - $sum(PurchaseReturn::class, 'amount')
            + $sum(\App\Models\Account\PurchaseReturnPayment::class, 'amount')
            - $sum(\App\Models\Account\Settlement::class, 'amount', 'user_id', ['type' => 'Minus'])
            + $sum(\App\Models\Account\Settlement::class, 'amount', 'user_id', ['type' => 'Plus'])
        , 2);
    }
}
