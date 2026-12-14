<?php

namespace App\Http\Requests\Admin\Sample;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for BOM Items, built from the column types of `bom_items`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class BomItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('bomitem')?->id;

        return [
            'bom_id' => ['required', 'integer', 'exists:boms,id'],
            'product_id' => ['required', 'integer', Rule::exists('products', 'id')->whereIn('item_type', ['fabric', 'trim', 'accessory', 'packing'])],
            'color_id' => ['nullable', 'integer', 'exists:colors,id'],
            'consumption' => ['required', 'numeric', 'min:0.001'],
            'uom_id' => ['required', 'integer', 'exists:uoms,id'],
            'wastage_pct' => ['required', 'numeric', 'min:0', 'max:100'],
            'placement' => ['nullable', 'string', 'max:191'],
            'supplier_id' => ['nullable', 'integer', Rule::exists('users', 'id')->whereIn('type', ['supplier', 'factory'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'bom_id' => 'BOM',
            'product_id' => 'Product',
            'color_id' => 'Color',
            'consumption' => 'Consumption',
            'uom_id' => 'UOM',
            'wastage_pct' => 'Wastage %',
            'placement' => 'Placement',
            'supplier_id' => 'Supplier',
        ];
    }
}
