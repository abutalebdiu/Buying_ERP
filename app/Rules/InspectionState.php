<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/**
 * Defects are recorded while an inspection is open; corrective actions are written once it is finished.
 * The value is an inspection id.
 */
class InspectionState implements ValidationRule
{
    public function __construct(private bool $finished)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_numeric($value)) {
            return;
        }
        $result = DB::table('inspections')->where('id', $value)->whereNull('deleted_at')->value('result');
        if ($this->finished && $result === null) {
            $fail(__('Finish the inspection first. Corrective actions are written on a finished inspection.'));
        } elseif (! $this->finished && $result !== null) {
            $fail(__('This inspection is finished, so its defects are fixed.'));
        }
    }
}
