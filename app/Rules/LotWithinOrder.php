<?php

namespace App\Rules;

use App\Support\Qc;
use App\Support\Sourcing;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** An inspected lot is never more than the order (or the chosen delivery) plus the ship tolerance. */
class LotWithinOrder implements ValidationRule
{
    public function __construct(private $orderId, private $deliveryId = null)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_numeric($value) || ! is_numeric($this->orderId)) {
            return;
        }
        $limit = Qc::lotLimit((int) $this->orderId, is_numeric($this->deliveryId) ? (int) $this->deliveryId : null);
        if ((float) $value > $limit + 0.0001) {
            $fail(is_numeric($this->deliveryId)
                ? __('The lot is more than this delivery can ship. At most :max pcs, with the ship tolerance.', ['max' => Sourcing::qty($limit)])
                : __('The lot is more than the order. At most :max pcs, with the ship tolerance.', ['max' => Sourcing::qty($limit)]));
        }
    }
}
