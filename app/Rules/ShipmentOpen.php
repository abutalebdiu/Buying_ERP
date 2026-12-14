<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/** Papers go on a shipment that is not cancelled; with $draftOnly, only while it is a draft. */
class ShipmentOpen implements ValidationRule
{
    public function __construct(private bool $draftOnly = false)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_numeric($value)) {
            return;
        }
        $stage = DB::table('shipments')->whereNull('deleted_at')->where('id', $value)->value('stage') ?: 'draft';
        if ($stage === 'cancelled') {
            $fail(__('This shipment is cancelled.'));
        } elseif ($this->draftOnly && $stage !== 'draft') {
            $fail(__('This shipment has left, so its lines and packing are fixed.'));
        }
    }
}
