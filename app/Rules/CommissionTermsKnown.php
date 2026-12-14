<?php

namespace App\Rules;

use App\Support\Commission;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * On a commission cost sheet the basis may be left empty only when the buyer has an agreement
 * in force to take it from (D03: the sheet overrides the agreement, the agreement is the default).
 */
class CommissionTermsKnown implements ValidationRule
{
    /** Runs on an empty value too, which is the case it is for. */
    public bool $implicit = true;

    public function __construct(private ?string $model, private $buyerId, private $styleId, private $qty)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($this->model !== 'commission' || ($value !== null && $value !== '')) {
            return;
        }
        if (! Commission::resolve($this->buyerId, $this->styleId, $this->qty)) {
            $fail(__('This buyer has no commission agreement in force, so enter the commission basis and rate.'));
        }
    }
}
