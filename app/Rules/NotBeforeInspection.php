<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/** A corrective action's dates are on or after the day of its inspection. */
class NotBeforeInspection implements ValidationRule
{
    public function __construct(private $inspectionId)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_numeric($this->inspectionId) || ! strtotime((string) $value)) {
            return;
        }
        $on = DB::table('inspections')->where('id', $this->inspectionId)->value('inspected_on');
        if ($on && date('Y-m-d', strtotime((string) $value)) < $on) {
            $fail(__('This date is before the inspection (:date).', ['date' => date('d M Y', strtotime($on))]));
        }
    }
}
