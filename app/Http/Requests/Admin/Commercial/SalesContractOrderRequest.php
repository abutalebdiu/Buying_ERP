<?php

namespace App\Http\Requests\Admin\Commercial;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Sales Contract Orders, built from the column types of `sales_contract_orders`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class SalesContractOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('salescontractorder')?->id;

        return [
            'sales_contract_id' => ['required', 'integer', 'exists:sales_contracts,id'],
            'order_id' => ['required', 'integer', 'exists:orders,id', Rule::unique('sales_contract_orders', 'order_id')->where('sales_contract_id', $this->input('sales_contract_id'))->ignore($id), new \App\Rules\ContractOrder($this->input('sales_contract_id'))],
            'value' => ['required', 'numeric', 'min:0.01', new \App\Rules\ContractOrder($this->input('sales_contract_id'), $this->input('order_id'), $this->route('salescontractorder'))],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'sales_contract_id' => 'Sales Contract',
            'order_id' => 'Order',
            'value' => 'Value on Contract',
        ];
    }
}
