<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/** A shipment line's delivery is a delivery of the same order (and of the same line, when the delivery names one). */
class DeliveryOfLine implements ValidationRule
{
    public function __construct(private $lineId)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_numeric($value) || ! is_numeric($this->lineId)) {
            return;
        }
        $line = DB::table('order_details')->where('id', $this->lineId)->first(['id', 'order_id']);
        $d = DB::table('order_deliveries')->whereNull('deleted_at')->where('id', $value)->first(['order_id', 'order_detail_id']);
        if (! $line || ! $d || (int) $d->order_id !== (int) $line->order_id || ($d->order_detail_id && (int) $d->order_detail_id !== (int) $line->id)) {
            $fail(__('This delivery is not a delivery of the chosen order line.'));
        }
    }
}
