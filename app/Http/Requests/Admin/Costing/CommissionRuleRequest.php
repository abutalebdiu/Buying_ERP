<?php

namespace App\Http\Requests\Admin\Costing;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Commission Rules, built from the column types of `commission_rules`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class CommissionRuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('commissionrule')?->id;

        return [
            'commission_agreement_id' => ['required', 'integer', 'exists:commission_agreements,id'],
            'scope' => ['required', Rule::in(array_keys(['all' => 'Whole agreement', 'product_category' => 'Product category', 'style' => 'Style']))],
            'scope_id' => ['nullable', 'integer', 'min:0', 'required_unless:scope,all', new \App\Rules\CommissionScopeExists($this->input('scope'))],
            'basis' => ['required', Rule::in(array_keys(['percent' => 'Percent of FOB', 'per_piece' => 'Per piece', 'per_dozen' => 'Per dozen', 'per_order' => 'Per order (fixed)']))],
            'rate' => ['required', 'numeric', 'min:0', \App\Support\Commission::rateLimitRule($this->input('basis'))],
            'min_qty' => ['required', 'numeric', 'min:0'],
            'priority' => ['required', 'integer', 'min:1', 'max:99'],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'commission_agreement_id' => 'Commission Agreement',
            'scope' => 'Scope',
            'scope_id' => 'Applies To',
            'basis' => 'Basis',
            'rate' => 'Rate',
            'min_qty' => 'From Qty',
            'priority' => 'Priority',
        ];
    }
}
