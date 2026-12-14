<?php

namespace App\Rules;

use App\Lib\FinancialYears;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A date must fall inside an open financial year.
 *
 * Put this on the date field of anything that records money, so the person
 * gets the message beside the field they typed in. The model guards in
 * `PostsToLedger` and `PaymentLedger` catch whatever misses it.
 */
class OpenFinancialYear implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (blank($value)) {
            return; // Empty means "today", which the year guard sorts out.
        }

        if ($problem = FinancialYears::problemWith($value)) {
            $fail($problem);
        }
    }
}
