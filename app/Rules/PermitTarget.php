<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/** A permit is for a shipment, a sales contract, or the company itself (a licence names no record). */
class PermitTarget implements ValidationRule
{
    public function __construct(private ?string $for)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $table = ['shipment' => 'shipments', 'sales_contract' => 'sales_contracts'][$this->for] ?? null;
        if ($table === null) {
            if ($value !== null && $value !== '') {
                $fail(__('Leave :attribute empty for a company licence.'));
            }

            return;
        }
        if ($value === null || $value === '') {
            $fail(__('Pick the :what this permit is for.', ['what' => $this->for === 'shipment' ? __('shipment') : __('sales contract')]));

            return;
        }
        if (! DB::table($table)->whereNull('deleted_at')->where('id', $value)->exists()) {
            $fail(__('The selected :attribute is invalid.'));
        }
    }
}
