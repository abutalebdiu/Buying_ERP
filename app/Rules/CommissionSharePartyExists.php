<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/** A commission share goes to an agent (a party of type agent) or to an employee. */
class CommissionSharePartyExists implements ValidationRule
{
    public function __construct(private ?string $type)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $exists = match ($this->type) {
            'agent' => DB::table('users')->where('id', $value)->where('type', 'agent')->exists(),
            'employee' => DB::table('employees')->where('id', $value)->when(\Illuminate\Support\Facades\Schema::hasColumn('employees', 'deleted_at'), fn ($q) => $q->whereNull('deleted_at'))->exists(),
            default => true, // the type itself is reported by its own rule
        };
        if (! $exists) {
            $fail($this->type === 'agent' ? __('Choose an agent from the party list.') : __('Choose an employee.'));
        }
    }
}
