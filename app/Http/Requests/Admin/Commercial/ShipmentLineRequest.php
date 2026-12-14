<?php

namespace App\Http\Requests\Admin\Commercial;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Shipment Lines, built from the column types of `shipment_lines`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class ShipmentLineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('shipmentline')?->id;

        return [
            'shipment_id' => ['required', 'integer', 'exists:shipments,id', new \App\Rules\ShipmentOpen(true)],
            'order_detail_id' => ['required', 'integer', 'exists:order_details,id', Rule::unique('shipment_lines', 'order_detail_id')->where('shipment_id', $this->input('shipment_id'))->ignore($id), new \App\Rules\ShipmentLineOrder($this->input('shipment_id'))],
            'order_delivery_id' => ['nullable', 'integer', 'exists:order_deliveries,id', new \App\Rules\DeliveryOfLine($this->input('order_detail_id'))],
            'qty' => ['required', 'numeric', 'min:1', new \App\Rules\ShipQty($this->input('order_detail_id'), $this->route('shipmentline'))],
            'cartons' => ['nullable', 'integer', 'min:0', 'max:99999'],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'shipment_id' => 'Shipment',
            'order_detail_id' => 'Order Line',
            'order_delivery_id' => 'Delivery',
            'qty' => 'Qty (pcs)',
            'cartons' => 'Cartons',
        ];
    }
}
