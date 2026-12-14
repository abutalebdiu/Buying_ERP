<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/** Once an RFQ's comparative statement is approved, its quotes and the statement are fixed. */
class RfqOpen implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_numeric($value)) {
            return;
        }
        $approved = DB::table('comparative_statements')->where('rfq_id', $value)->whereNull('deleted_at')->whereNotNull('approved_at')->exists();
        if ($approved) {
            $fail(__('This RFQ\'s comparative statement is approved, so its quotes and choice can no longer change.'));
        }
    }
}
