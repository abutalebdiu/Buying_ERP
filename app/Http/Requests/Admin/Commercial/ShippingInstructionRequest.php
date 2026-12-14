<?php

namespace App\Http\Requests\Admin\Commercial;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Shipping Instructions, built from the column types of `shipping_instructions`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class ShippingInstructionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('shippinginstruction')?->id;

        return [
            'shipment_id' => ['required', 'integer', 'exists:shipments,id', new \App\Rules\ShipmentOpen],
            'sent_on' => ['required', 'date', 'before_or_equal:today'],
            'notify_party' => ['nullable', 'string'],
            'consignee' => ['required', 'string', 'min:10'],
            'marks' => ['nullable', 'string'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'shipment_id' => 'Shipment',
            'sent_on' => 'Sent On',
            'notify_party' => 'Notify Party',
            'consignee' => 'Consignee',
            'marks' => 'Shipping Marks',
        ];
    }
}
