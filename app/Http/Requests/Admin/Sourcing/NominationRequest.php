<?php

namespace App\Http\Requests\Admin\Sourcing;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Nominations, built from the column types of `nominations`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class NominationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('nomination')?->id;

        return [
            'order_detail_id' => ['required', 'integer', 'exists:order_details,id', new \App\Rules\OrderReadyForSourcing(true)],
            'factory_id' => ['required', 'integer', Rule::exists('users', 'id')->whereIn('type', ['factory']), Rule::unique('nominations', 'factory_id')->where('order_detail_id', $this->input('order_detail_id'))->whereNull('deleted_at')->ignore($id)],
            'qty' => ['required', 'numeric', 'min:1', new \App\Rules\NominationQty($this->input('order_detail_id'), $this->route('nomination')?->id ?? $this->route('nomination'))],
            'factory_price' => ['required', 'numeric', 'min:0.0001'],
            'currency_id' => ['required', 'integer', 'exists:currencies,id'],
            'exchange_rate' => ['required', 'numeric', 'min:1.0E-6'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'order_detail_id' => 'Order Line',
            'factory_id' => 'Nominated Factory',
            'qty' => 'Qty',
            'factory_price' => 'Factory Price / pc',
            'currency_id' => 'Currency',
            'exchange_rate' => 'Exchange Rate',
        ];
    }
}
