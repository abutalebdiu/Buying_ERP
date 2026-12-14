<?php

namespace App\Http\Requests\Admin\Commercial;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Packing Lists, built from the column types of `packing_lists`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class PackingListRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('packinglist')?->id;

        return [
            'shipment_id' => ['required', 'integer', 'exists:shipments,id', new \App\Rules\ShipmentOpen(true), new \App\Rules\FixedOnceLines('packing_lists', $this->route('packinglist'), 'cartons', 'packing_list_id')],
            'commercial_invoice_id' => ['nullable', 'integer', Rule::exists('commercial_invoices', 'id')->where('shipment_id', $this->input('shipment_id'))],
            'remarks' => ['nullable', 'string'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'shipment_id' => 'Shipment',
            'commercial_invoice_id' => 'Commercial Invoice',
            'remarks' => 'Remarks',
        ];
    }
}
