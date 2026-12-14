<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/** An EXP form is made on a final commercial invoice with a value (D07: the whole invoice value). */
class CiForExp implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_numeric($value)) {
            return;
        }
        $ci = DB::table('commercial_invoices')->whereNull('deleted_at')->where('id', $value)->first(['stage', 'total']);
        if (! $ci) {
            return;
        }
        if (($ci->stage ?: 'draft') !== 'final') {
            $fail(__('Make the commercial invoice final first: the EXP carries its value.'));
        } elseif ((float) $ci->total <= 0) {
            $fail(__('The commercial invoice has no value.'));
        }
    }
}
