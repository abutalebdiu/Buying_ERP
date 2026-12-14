<?php

namespace App\Rules;

use App\Support\Sourcing;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * All factory POs together (cancelled ones aside) may not hold more of an order line than the
 * line's qty plus the order's ship tolerance. The PO line being edited is left out of the sum.
 */
class PoLineQty implements ValidationRule
{
    public function __construct(private $lineId, private $exceptId = null)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_numeric($value) || ! is_numeric($this->lineId)) {
            return;
        }
        [$limit, $tolerance] = Sourcing::lineLimit((int) $this->lineId);
        $left = round($limit - Sourcing::lineOnPos((int) $this->lineId, $this->exceptId ? (int) $this->exceptId : null), 3);
        if ((float) $value > $left + 0.0005) {
            $fail(__('Only :left more of this order line can go on factory POs (:total in all:tol).', [
                'left' => Sourcing::qty(max($left, 0)),
                'total' => Sourcing::qty($limit),
                'tol' => $tolerance > 0 ? ', ' . __('with the :pct% ship tolerance', ['pct' => Sourcing::qty($tolerance)]) : '',
            ]));
        }
    }
}
