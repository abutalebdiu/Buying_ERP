<?php

namespace App\Http\Requests\Admin\Lc;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Orders on LC, built from the column types of `lc_orders`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class LcOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('lcorder')?->id;

        return [
            'lc_id' => ['required', 'integer', 'exists:lcs,id'],
            'order_id' => ['required', 'integer', 'exists:orders,id', Rule::unique('lc_orders', 'order_id')->where('lc_id', $this->input('lc_id'))->ignore($id), Rule::unique('lc_orders', 'order_id')->where('lc_id', $this->input('lc_id'))->ignore($id), new \App\Rules\LcOrder($this->input("lc_id"), null, $id)],
            'value' => ['required', 'numeric', 'min:0.01', new \App\Rules\LcOrder($this->input("lc_id"), $this->input("order_id"), $id)],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'lc_id' => 'LC',
            'order_id' => 'Order',
            'value' => 'Value on LC',
        ];
    }
}
