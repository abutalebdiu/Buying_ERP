<?php

namespace App\Http\Requests\Admin\Costing;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Commission Agreements, built from the column types of `commission_agreements`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class CommissionAgreementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('commissionagreement')?->id;

        return [
            'code' => ['required', 'string', 'max:30', Rule::unique('commission_agreements', 'code')->ignore($id)],
            'buyer_id' => ['required', 'integer', Rule::exists('users', 'id')->whereIn('type', ['buyer', 'customer'])],
            'factory_id' => ['nullable', 'integer', Rule::exists('users', 'id')->whereIn('type', ['factory'])],
            'payer' => ['nullable', Rule::in(array_keys(['buyer' => 'Buyer pays', 'factory' => 'Factory pays'])), 'required_if:money_path,commission_only'],
            'money_path' => ['required', Rule::in(array_keys(['pass_through' => 'Full payment through buying house', 'commission_only' => 'Commission only (buyer pays factory direct)']))],
            'basis' => ['required', Rule::in(array_keys(['percent' => 'Percent of FOB', 'per_piece' => 'Per piece', 'per_dozen' => 'Per dozen', 'per_order' => 'Per order (fixed)']))],
            'rate' => ['required', 'numeric', 'min:0', \App\Support\Commission::rateLimitRule($this->input('basis'))],
            'currency_id' => ['required', 'integer', 'exists:currencies,id'],
            'valid_from' => ['required', 'date'],
            'valid_to' => ['nullable', 'date', ...($this->filled('valid_from') ? ['after_or_equal:valid_from'] : [])],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'code' => 'Code',
            'buyer_id' => 'Buyer',
            'factory_id' => 'Factory',
            'payer' => 'Payer',
            'money_path' => 'Money Path',
            'basis' => 'Commission Basis',
            'rate' => 'Commission Rate',
            'currency_id' => 'Currency',
            'valid_from' => 'Valid From',
            'valid_to' => 'Valid To',
        ];
    }
}
