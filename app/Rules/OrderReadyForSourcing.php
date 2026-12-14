<?php

namespace App\Rules;

use App\Support\Sourcing;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/**
 * Factory POs, nominations, material bookings and production reports go only on a confirmed
 * order that has not shipped, closed or been cancelled. The value is an order id, or an order
 * line id when $viaLine is true.
 */
class OrderReadyForSourcing implements ValidationRule
{
    public function __construct(private bool $viaLine = false)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_numeric($value)) {
            return;
        }
        $orderId = $this->viaLine ? DB::table('order_details')->where('id', $value)->value('order_id') : $value;
        $status = DB::table('orders')->where('id', $orderId)->whereNull('deleted_at')->value('order_status') ?: 'Draft';
        if (! in_array($status, Sourcing::SOURCING_ORDER_STATUSES, true)) {
            $fail(__('This order is :status. Sourcing starts once the order is confirmed and stops when it ships, closes or is cancelled.', ['status' => strtolower(__($status))]));
        }
    }
}
