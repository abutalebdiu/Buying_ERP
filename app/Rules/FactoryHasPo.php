<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/** Production is reported only by a factory that holds an issued (or closed) PO on the order. */
class FactoryHasPo implements ValidationRule
{
    public function __construct(private $orderId)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_numeric($value) || ! is_numeric($this->orderId)) {
            return;
        }
        $has = DB::table('factory_pos')->where('order_id', $this->orderId)->where('factory_id', $value)
            ->whereNull('deleted_at')->whereIn('stage', ['issued', 'closed'])->exists();
        if (! $has) {
            $fail(__('This factory has no issued PO on this order. Issue its factory PO first.'));
        }
    }
}
