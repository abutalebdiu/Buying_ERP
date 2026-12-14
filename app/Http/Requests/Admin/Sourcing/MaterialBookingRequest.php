<?php

namespace App\Http\Requests\Admin\Sourcing;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Material Bookings, built from the column types of `material_bookings`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class MaterialBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('materialbooking')?->id;

        return [
            'code' => ['required', 'string', 'max:30', Rule::unique('material_bookings', 'code')->ignore($id)],
            'order_id' => ['required', 'integer', 'exists:orders,id', new \App\Rules\OrderReadyForSourcing, new \App\Rules\DirectExportOrder],
            'supplier_id' => ['required', 'integer', Rule::exists('users', 'id')->whereIn('type', ['supplier', 'factory'])],
            'product_id' => ['required', 'integer', Rule::exists('products', 'id')->whereIn('item_type', ['fabric', 'trim', 'accessory', 'packing'])],
            'qty' => ['required', 'numeric', 'min:0.001'],
            'uom_id' => ['required', 'integer', 'exists:uoms,id'],
            'price' => ['required', 'numeric', 'min:0.0001'],
            'currency_id' => ['required', 'integer', 'exists:currencies,id'],
            'exchange_rate' => ['required', 'numeric', 'min:1.0E-6'],
            'eta' => ['required', 'date'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'code' => 'Booking No.',
            'order_id' => 'Order',
            'supplier_id' => 'Supplier',
            'product_id' => 'Material',
            'qty' => 'Qty',
            'uom_id' => 'Unit',
            'price' => 'Price',
            'currency_id' => 'Currency',
            'exchange_rate' => 'Exchange Rate',
            'eta' => 'ETA',
        ];
    }
}
