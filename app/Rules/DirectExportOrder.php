<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/**
 * D02: materials are booked by the buying house only on a direct export order. On a buying-house
 * commission order the factory buys its own materials.
 */
class DirectExportOrder implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_numeric($value)) {
            return;
        }
        $model = DB::table('orders')->where('id', $value)->value('business_model');
        if ($model !== 'direct') {
            $fail(__('Materials are booked only on a direct export order. On a buying house commission order the factory buys its own materials.'));
        }
    }
}
