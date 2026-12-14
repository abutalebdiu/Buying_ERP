<?php

namespace App\Http\Requests\Admin\Costing;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Cost Sheet Items, built from the column types of `cost_sheet_items`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class CostSheetItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('costsheetitem')?->id;

        return [
            'cost_sheet_id' => ['required', 'integer', 'exists:cost_sheets,id'],
            'cost_head_id' => ['required', 'integer', 'exists:cost_heads,id'],
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'consumption' => ['required', 'numeric', 'min:0.001'],
            'unit_price' => ['required', 'numeric', 'min:0'],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'cost_sheet_id' => 'Cost Sheet',
            'cost_head_id' => 'Cost Head',
            'product_id' => 'Product',
            'consumption' => 'Consumption',
            'unit_price' => 'Unit Price',
        ];
    }
}
