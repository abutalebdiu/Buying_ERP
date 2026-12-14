<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** A T&A task done after its planned date says why it was late. */
class DelayReasonWhenLate implements ValidationRule
{
    public bool $implicit = true;

    public function __construct(private $plannedOn, private $actualOn)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $planned = strtotime((string) $this->plannedOn);
        $actual = strtotime((string) $this->actualOn);
        if ($planned && $actual && $actual > $planned && ($value === null || $value === '')) {
            $fail(__('This task was done after its planned date, so choose the delay reason.'));
        }
    }
}
