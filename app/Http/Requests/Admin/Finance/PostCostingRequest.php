<?php

namespace App\Http\Requests\Admin\Finance;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Post Costing, built from the column types of `post_costings`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class PostCostingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('postcosting')?->id;

        return [
            'order_id' => ['required', 'integer', 'exists:orders,id', new \App\Rules\FinanceCheck("pc_order", $this->all(), $id)],
            'cost_head_id' => ['required', 'integer', 'exists:cost_heads,id', Rule::unique('post_costings', 'cost_head_id')->where('order_id', $this->input('order_id'))->whereNull('deleted_at')->ignore($id), Rule::unique('post_costings', 'cost_head_id')->where('order_id', $this->input('order_id'))->whereNull('deleted_at')->ignore($id)],
            'planned' => ['required', 'numeric', 'min:0'],
            'actual' => ['required', 'numeric', 'min:0'],
            'currency_id' => ['required', 'integer', 'exists:currencies,id'],
            'exchange_rate' => ['required', 'numeric', 'min:1.0E-6', new \App\Rules\BaseCurrencyRate($this->input("currency_id"))],
            'remarks' => ['nullable', 'string'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'order_id' => 'Order',
            'cost_head_id' => 'Cost Head',
            'planned' => 'Planned (cost sheet)',
            'actual' => 'Actual',
            'currency_id' => 'Currency',
            'exchange_rate' => 'Rate to BDT',
            'remarks' => 'Remarks',
        ];
    }
}
