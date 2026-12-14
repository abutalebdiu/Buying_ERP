<?php

namespace App\Rules;

use App\Support\Export;
use App\Support\Sourcing;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Shipments may not carry more of an order line than its qty plus the order's ship tolerance. */
class ShipQty implements ValidationRule
{
    public function __construct(private $lineId, private $exceptId = null)
    {
        $this->exceptId = is_object($this->exceptId) ? $this->exceptId->getKey() : $this->exceptId;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_numeric($value) || ! is_numeric($this->lineId)) {
            return;
        }
        [$limit, $tolerance] = Sourcing::lineLimit((int) $this->lineId);
        $left = round($limit - Export::shippedQty((int) $this->lineId, $this->exceptId ? (int) $this->exceptId : null), 3);
        if ((float) $value > $left + 0.0005) {
            $fail(__('Only :left more of this order line can ship (:total in all:tol, other shipments included).', [
                'left' => Export::qty(max($left, 0)), 'total' => Export::qty($limit),
                'tol' => $tolerance > 0 ? ', ' . __('with the :pct% ship tolerance', ['pct' => rtrim(rtrim(number_format($tolerance, 2), '0'), '.')]) : '',
            ]));
        }
    }
}
