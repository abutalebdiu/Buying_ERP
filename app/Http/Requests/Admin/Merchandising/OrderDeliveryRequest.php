<?php

namespace App\Http\Requests\Admin\Merchandising;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Order Deliveries, built from the column types of `order_deliveries`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class OrderDeliveryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('orderdelivery')?->id;

        return [
            'order_id' => ['required', 'integer', 'exists:orders,id', new \App\Rules\OrderOpen],
            'order_detail_id' => ['nullable', 'integer', Rule::exists('order_details', 'id')->where('order_id', $this->input('order_id'))],
            'delivery_no' => ['required', 'integer', 'min:1', 'max:99', Rule::unique('order_deliveries', 'delivery_no')->where('order_id', $this->input('order_id'))->whereNull('deleted_at')->ignore($id)],
            'ex_factory_on' => ['required', 'date'],
            'etd' => ['nullable', 'date', ...($this->filled('ex_factory_on') ? ['after_or_equal:ex_factory_on'] : [])],
            'qty' => ['required', 'numeric', 'min:0.001', new \App\Rules\QtyWithinOrder('order_deliveries', $this->input('order_id'), $this->input('order_detail_id'), $this->route('orderdelivery')?->id ?? $this->route('orderdelivery'))],
            'ship_mode' => ['required', Rule::in(array_keys(['sea' => 'Sea', 'air' => 'Air', 'sea_air' => 'Sea-air', 'road' => 'Road', 'courier' => 'Courier']))],
            'destination_port_id' => ['nullable', 'integer', 'exists:ports,id', new \App\Rules\NotLoadingPort($this->input('order_id'))],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'order_id' => 'Order',
            'order_detail_id' => 'Order Line',
            'delivery_no' => 'Delivery No',
            'ex_factory_on' => 'Ex Factory On',
            'etd' => 'ETD',
            'qty' => 'Qty',
            'ship_mode' => 'Ship Mode',
            'destination_port_id' => 'Destination Port',
        ];
    }
}
