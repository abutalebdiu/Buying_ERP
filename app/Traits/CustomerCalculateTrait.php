<?php

namespace App\Traits;

use Carbon\Carbon;
use App\Models\User;
use App\Models\Order\Order;
use App\Models\Account\OrderPayment;
use App\Models\Account\TransactionHistory;
use App\Models\Account\CustomerAdvance;
use App\Models\Order\OrderReturn;
use App\Models\Account\OrderReturnPayment;
use App\Models\Account\CustomerDuePayment;
use App\Models\Account\Settlement;

trait CustomerCalculateTrait
{
    use ProcessByDate;

    public $from;
    public $to;

    public function __construct()
    {
        [$this->from, $this->to] = $this->processByDateRange(request());
    }

    public function getCustomerDue($request, $id): float
    {
        return $this->calculateTotalDue($id);
    }

    public function getCustomer(int $id): User
    {
        return User::findOrFail($id);
    }

    public function getTotalAdvance(int $id): float
    {
        $totalAdvance = $this->wherePeriod(CustomerAdvance::query(), $this->from, $this->to)
            ->where('customer_id', $id)
            ->sum('amount');

        $usedAmount = CustomerAdvance::where('customer_id', $id)->sum('used_amount');

        return $totalAdvance - $usedAmount;
    }

    public function getTotalOrders(int $id): int
    {
        return $this->wherePeriod(Order::query(), $this->from, $this->to)
            ->where('customer_id', $id)
            ->count();
    }

    public function getTotalReturns(int $id): float
    {
        // A return has no business date of its own; it counts when it was entered (as ProfitLoss does).
        return OrderReturn::whereBetween('created_at', [$this->from, $this->to])
            ->where('customer_id', $id)
            ->sum('totalamount');
    }

    public function getTotalAmount(int $id): float
    {
        return $this->wherePeriod(Order::query(), $this->from, $this->to)
            ->where('customer_id', $id)
            ->sum('totalamount');
    }

    public function getOpeningDue(int $id): float
    {
        // users.opening is nullable; returning it raw tripped the float return
        // type and 500'd the customer/supplier report.
        return (float) ($this->getCustomer($id)->opening ?? 0);
    }

    public function lessAmountCalculate(int $id): float
    {
        return $this->wherePeriod(OrderPayment::query(), $this->from, $this->to)
            ->where('customer_id', $id)
            ->sum('less_amount');
    }

    public function getTotalPaidAmount(int $id): float
    {
        return $this->wherePeriod(OrderPayment::query(), $this->from, $this->to)
            ->where('customer_id', $id)
            ->sum('amount');
    }

    public function getTotalOrderPaid(int $id): float
    {
        return $this->wherePeriod(OrderPayment::query(), $this->from, $this->to)
            ->where('customer_id', $id)
            ->where('order_id', '!=', 0)
            ->sum(\DB::raw('COALESCE(amount, 0) + COALESCE(advance_amount, 0)'));
    }

    /** Cash paid back to the customer against returns. */
    public function getTotalRefunded(int $id): float
    {
        return $this->wherePeriod(OrderReturnPayment::query(), $this->from, $this->to)
            ->where('customer_id', $id)
            ->sum('amount');
    }

    /** Due payments: cash plus the less amount. */
    public function getTotalDueReceived(int $id): float
    {
        return $this->wherePeriod(CustomerDuePayment::query(), $this->from, $this->to)
            ->where('customer_id', $id)
            ->sum('total_amount');
    }

    /** Positive when the settlements reduce what the customer owes. */
    public function getNetSettlement(int $id): float
    {
        $sum = fn (string $type) => (float) $this->wherePeriod(Settlement::query(), $this->from, $this->to)
            ->where('user_id', $id)
            ->where('type', $type)
            ->sum('amount');

        return $sum('Plus') - $sum('Minus');
    }

    public function calculateTotalDue(int $id): float
    {
        $totalAmount = $this->getTotalAmount($id);
        $openingDue = $this->getOpeningDue($id);
        $orderPaid = $this->getTotalOrderPaid($id);
        $return = $this->getTotalReturns($id);
        $lessAmount = $this->lessAmountCalculate($id);

        return ($totalAmount + $openingDue) - ($orderPaid + $lessAmount + $return) + $this->getTotalRefunded($id)
            - $this->getTotalDueReceived($id) - $this->getNetSettlement($id);
    }
}
