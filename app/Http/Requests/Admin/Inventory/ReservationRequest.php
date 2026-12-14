<?php

namespace App\Http\Requests\Admin\Inventory;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Reservations, built from the column types of `reservations`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class ReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('reservation')?->id;

        return [
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            'order_id' => ['required', 'integer', 'exists:orders,id', new \App\Rules\OrderReadyForStock],
            'qty' => ['required', 'numeric', 'min:0.001', new \App\Rules\StockAvailable('reservation', $this->input('product_id'), $this->input('warehouse_id'), null, null, null, $this->route('reservation'))],
            'remarks' => ['nullable', 'string'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'product_id' => 'Product',
            'warehouse_id' => 'Warehouse',
            'order_id' => 'For Order',
            'qty' => 'Qty',
            'remarks' => 'Remarks',
        ];
    }
}
