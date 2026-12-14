<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/** Nothing new is planned on an order that is closed or cancelled. */
class OrderOpen implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $status = DB::table('orders')->where('id', $value)->whereNull('deleted_at')->value('order_status');
        if (in_array($status, ['Closed', 'Cancelled'], true)) {
            $fail(__('This order is :status, so nothing can be added or changed on it.', ['status' => strtolower(__($status))]));
        }
    }
}
