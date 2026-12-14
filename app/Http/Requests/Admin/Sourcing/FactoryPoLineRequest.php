<?php

namespace App\Http\Requests\Admin\Sourcing;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Factory PO Lines, built from the column types of `factory_po_lines`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class FactoryPoLineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('factorypoline')?->id;

        return [
            'factory_po_id' => ['required', 'integer', 'exists:factory_pos,id', new \App\Rules\FactoryPoDraft],
            'order_detail_id' => ['required', 'integer', 'exists:order_details,id', Rule::unique('factory_po_lines', 'order_detail_id')->where('factory_po_id', $this->input('factory_po_id'))->ignore($id), Rule::exists('order_details', 'id')->whereNull('deleted_at')->where('order_id', \App\Models\Sourcing\FactoryPo::find($this->input('factory_po_id'))?->order_id)],
            'qty' => ['required', 'numeric', 'min:1', new \App\Rules\PoLineQty($this->input('order_detail_id'), $this->route('factorypoline')?->id ?? $this->route('factorypoline'))],
            'price' => ['required', 'numeric', 'min:0.0001'],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'factory_po_id' => 'Factory PO',
            'order_detail_id' => 'Order Line',
            'qty' => 'Qty',
            'price' => 'Price / pc',
        ];
    }
}
