<?php

namespace App\Http\Requests\Admin\Commercial;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for CI Lines, built from the column types of `ci_lines`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class CiLineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('ciline')?->id;

        return [
            'commercial_invoice_id' => ['required', 'integer', 'exists:commercial_invoices,id', new \App\Rules\DraftDocument('commercial_invoices')],
            'order_detail_id' => ['required', 'integer', 'exists:order_details,id', Rule::unique('ci_lines', 'order_detail_id')->where('commercial_invoice_id', $this->input('commercial_invoice_id'))->ignore($id), new \App\Rules\OnShipment('ci', $this->input('commercial_invoice_id'))],
            'description' => ['nullable', 'string', 'max:191'],
            'hs_code_id' => ['nullable', 'integer', 'exists:hs_codes,id'],
            'qty' => ['required', 'numeric', 'min:1', new \App\Rules\OnShipment('ci', $this->input('commercial_invoice_id'), $this->input('order_detail_id'), $this->route('ciline'))],
            'uom_id' => ['nullable', 'integer', 'exists:uoms,id'],
            'unit_price' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'commercial_invoice_id' => 'Commercial Invoice',
            'order_detail_id' => 'Order Line',
            'description' => 'Description',
            'hs_code_id' => 'HS Code',
            'qty' => 'Qty',
            'uom_id' => 'Unit',
            'unit_price' => 'Unit Price',
        ];
    }
}
