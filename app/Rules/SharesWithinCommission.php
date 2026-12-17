<?php

namespace App\Rules;

use App\Models\Order\Order;
use App\Support\OrderMerch;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/**
 * Commission is shared out of what the order earns, so the shares cannot pass it.
 * The order's commission is fixed when the order is confirmed (D03), so shares wait for that.
 */
class SharesWithinCommission implements ValidationRule
{
    public function __construct(private $orderId, private ?string $basis, private $exceptId = null)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $order = $this->orderId ? Order::find($this->orderId) : null;
        if (! $order || ! is_numeric($value)) {
            return;
        }
        if (! OrderMerch::isConfirmed($order)) {
            $fail(__('Confirm the order first: its commission is fixed at confirmation, and shares come out of it.'));

            return;
        }
        $total = OrderMerch::commissionTotal($order);
        if ($total <= 0) {
            $fail(__('This order earns no commission, so there is nothing to share.'));

            return;
        }
        $amount = \App\Models\Merchandising\CommissionShare::amountFor($order, $this->basis, (float) $value);
        $others = (float) DB::table('commission_shares')->whereNull('deleted_at')->where('order_id', $order->id)
            ->when($this->exceptId, fn ($q) => $q->where('id', '!=', $this->exceptId))->sum('amount');
        if ($others + $amount > $total + 0.00005) {
            $fail(__('The shares would come to :shares, more than the order commission of :total.', [
                'shares' => number_format($others + $amount, 2), 'total' => number_format($total, 2),
            ]));
        }
    }
}
