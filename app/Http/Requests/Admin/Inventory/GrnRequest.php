<?php

namespace App\Http\Requests\Admin\Inventory;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for GRNs, built from the column types of `grns`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class GrnRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('grn')?->id;

        return [
            'warehouse_id' => ['required', 'integer', 'exists:warehouses,id', new \App\Rules\FixedOnceLines('grns', $this->route('grn'), 'grn_lines', 'grn_id')],
            'supplier_id' => ['required', 'integer', Rule::exists('users', 'id')->whereIn('type', ['supplier', 'factory'])],
            'purchase_id' => ['nullable', 'integer', Rule::exists('purchses', 'id')->where('supplier_id', $this->input('supplier_id')), new \App\Rules\FixedOnceLines('grns', $this->route('grn'), 'grn_lines', 'grn_id')],
            'material_booking_id' => ['nullable', 'integer', Rule::exists('material_bookings', 'id')->where('supplier_id', $this->input('supplier_id')), 'prohibits:purchase_id', new \App\Rules\FixedOnceLines('grns', $this->route('grn'), 'grn_lines', 'grn_id')],
            'received_on' => ['required', 'date', 'before_or_equal:today'],
            'challan_no' => ['nullable', 'string', 'max:60'],
            'remarks' => ['nullable', 'string'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'warehouse_id' => 'Warehouse',
            'supplier_id' => 'Supplier',
            'purchase_id' => 'Purchase',
            'material_booking_id' => 'Material Booking',
            'received_on' => 'Received On',
            'challan_no' => 'Supplier Challan No.',
            'remarks' => 'Remarks',
        ];
    }
}
