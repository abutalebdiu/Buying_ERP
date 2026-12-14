<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/**
 * A commission rule's scope_id points at the table its scope names:
 * a product category or a style. "Whole agreement" takes no id.
 */
class CommissionScopeExists implements ValidationRule
{
    public function __construct(private ?string $scope)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $table = match ($this->scope) {
            'product_category' => 'product_categories',
            'style' => 'styles',
            default => null,
        };

        if ($table === null) {
            if ($value !== null && $value !== '') {
                $fail(__('Leave :attribute empty when the rule covers the whole agreement.'));
            }

            return;
        }

        $found = DB::table($table)->where('id', $value)->whereNull('deleted_at')->exists();
        if (! $found) {
            $fail(__('The selected :attribute is not a valid :what.', ['what' => $this->scope === 'style' ? __('style') : __('product category')]));
        }
    }
}
