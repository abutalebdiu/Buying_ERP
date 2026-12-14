<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/** A quote past its validity date cannot be chosen; ask the factory to confirm the price again. */
class QuoteStillValid implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_numeric($value)) {
            return;
        }
        $until = DB::table('rfq_quotes')->where('id', $value)->value('valid_until');
        if ($until && $until < now()->toDateString()) {
            $fail(__('This quote was valid until :date. Ask the factory to confirm its price again before choosing it.', ['date' => \Carbon\Carbon::parse($until)->format('d M Y')]));
        }
    }
}
