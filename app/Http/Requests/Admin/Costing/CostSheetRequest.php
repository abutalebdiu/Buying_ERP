<?php

namespace App\Http\Requests\Admin\Costing;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Cost Sheets, built from the column types of `cost_sheets`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class CostSheetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('costsheet')?->id;

        return [
            'code' => ['required', 'string', 'max:30', Rule::unique('cost_sheets', 'code')->ignore($id)],
            'style_id' => ['required', 'integer', Rule::exists('styles', 'id')->where('buyer_id', $this->input('buyer_id'))],
            'buyer_id' => ['required', 'integer', Rule::exists('users', 'id')->whereIn('type', ['buyer', 'customer'])],
            'business_model' => ['required', Rule::in(array_keys(['commission' => 'Buying house commission', 'direct_export' => 'Direct export']))],
            'currency_id' => ['required', 'integer', 'exists:currencies,id'],
            'exchange_rate' => ['required', 'numeric', 'min:1.0E-6'],
            'qty' => ['required', 'numeric', 'min:1'],
            'factory_price' => ['required', 'numeric', 'min:0'],
            'commission_basis' => ['nullable', Rule::in(array_keys(['percent' => 'Percent of FOB', 'per_piece' => 'Per piece', 'per_dozen' => 'Per dozen', 'per_order' => 'Per order (fixed)'])), new \App\Rules\CommissionTermsKnown($this->input('business_model'), $this->input('buyer_id'), $this->input('style_id'), $this->input('qty'))],
            'commission_rate' => ['required', 'numeric', 'min:0', 'required_with:commission_basis', \App\Support\Commission::rateLimitRule($this->input('commission_basis'))],
            'target_price' => ['required', 'numeric', 'min:0'],
            'final_price' => ['required', 'numeric', 'min:0.0001'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'code' => 'Code',
            'style_id' => 'Style',
            'buyer_id' => 'Buyer',
            'business_model' => 'Business Model',
            'currency_id' => 'Currency',
            'exchange_rate' => 'Exchange Rate',
            'qty' => 'Order Qty',
            'factory_price' => 'Factory Price',
            'commission_basis' => 'Commission Basis',
            'commission_rate' => 'Commission Rate',
            'target_price' => 'Buyer Target Price',
            'final_price' => 'Final FOB Price',
        ];
    }
}
