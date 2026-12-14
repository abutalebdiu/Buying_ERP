<?php

namespace App\Rules;

use App\Support\Qc;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** An AQL is one of the standard values (ISO 2859-1), or 0 for none accepted. */
class AqlValue implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value !== null && $value !== '' && ! Qc::isAqlValue($value)) {
            $fail(__('Use a standard AQL: :list.', ['list' => implode(', ', array_map(fn ($v) => (string) $v, Qc::AQL_VALUES))]));
        }
    }
}
