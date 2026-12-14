<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/** Lines go on a GRN, transfer or count only while it is a draft. */
class DraftDocument implements ValidationRule
{
    public function __construct(private string $table)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_numeric($value)) {
            return;
        }
        $stage = DB::table($this->table)->whereNull('deleted_at')->where('id', $value)->value('stage');
        if ($stage && $stage !== 'draft') {
            $fail(__('This document is :stage, so its lines are fixed.', ['stage' => __($stage)]));
        }
    }
}
