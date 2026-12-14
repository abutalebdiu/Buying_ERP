<?php

namespace App\Rules;

use App\Support\Qc;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/** Inspections are made on a confirmed order that has not shipped, closed or been cancelled. */
class OrderReadyForQc implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_numeric($value)) {
            return;
        }
        $status = DB::table('orders')->where('id', $value)->whereNull('deleted_at')->value('order_status') ?: 'Draft';
        if (! in_array($status, Qc::QC_ORDER_STATUSES, true)) {
            $fail(__('This order is :status. Inspections are made once the order is confirmed and before it ships, closes or is cancelled.', ['status' => strtolower(__($status))]));
        }
    }
}
