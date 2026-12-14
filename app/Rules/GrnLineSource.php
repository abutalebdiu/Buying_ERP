<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/** On a GRN against a purchase, every line names the purchase line it receives; on any other GRN none does. */
class GrnLineSource implements ValidationRule
{
    public bool $implicit = true;

    public function __construct(private mixed $grnId)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $purchaseId = is_numeric($this->grnId) ? DB::table('grns')->where('id', $this->grnId)->value('purchase_id') : null;
        if (! $purchaseId) {
            if (filled($value)) {
                $fail(__('This GRN is not against a purchase, so leave the purchase line empty.'));
            }

            return;
        }
        if (blank($value)) {
            $fail(__('This GRN is against a purchase: choose the purchase line being received.'));

            return;
        }
        if (! DB::table('purchase_details')->whereNull('deleted_at')->where('id', $value)->where('purchase_id', $purchaseId)->exists()) {
            $fail(__('This line is not on the GRN\'s purchase.'));
        }
    }
}
