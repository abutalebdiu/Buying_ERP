<?php

namespace App\Rules;

use App\Support\Sourcing;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/** Stock is held for an order once it is confirmed, until it ships, closes or is cancelled. */
class OrderReadyForStock implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_numeric($value)) {
            return;
        }
        $status = DB::table('orders')->where('id', $value)->whereNull('deleted_at')->value('order_status') ?: 'Draft';
        if (! in_array($status, Sourcing::SOURCING_ORDER_STATUSES, true)) {
            $fail(__('This order is :status. Stock is reserved once the order is confirmed and before it ships, closes or is cancelled.', ['status' => strtolower(__($status))]));
        }
    }
}
