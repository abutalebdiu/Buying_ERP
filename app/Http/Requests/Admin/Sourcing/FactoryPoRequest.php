<?php

namespace App\Http\Requests\Admin\Sourcing;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Factory POs, built from the column types of `factory_pos`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class FactoryPoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('factorypo')?->id;

        return [
            'code' => ['required', 'string', 'max:30', Rule::unique('factory_pos', 'code')->ignore($id)],
            'order_id' => ['required', 'integer', 'exists:orders,id', new \App\Rules\OrderReadyForSourcing, new \App\Rules\FactoryPoDraft($this->route('factorypo')?->id ?? $this->route('factorypo')), \App\Support\Sourcing::keepOrderRule($this->route('factorypo'))],
            'factory_id' => ['required', 'integer', Rule::exists('users', 'id')->whereIn('type', ['factory'])],
            'po_date' => ['required', 'date'],
            'currency_id' => ['required', 'integer', 'exists:currencies,id'],
            'exchange_rate' => ['required', 'numeric', 'min:1.0E-6'],
            'ship_on' => ['required', 'date', ...($this->filled('po_date') ? ['after_or_equal:po_date'] : [])],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'code' => 'PO No.',
            'order_id' => 'Order',
            'factory_id' => 'Factory',
            'po_date' => 'PO Date',
            'currency_id' => 'Currency',
            'exchange_rate' => 'Exchange Rate',
            'ship_on' => 'Ex-Factory By',
        ];
    }
}
