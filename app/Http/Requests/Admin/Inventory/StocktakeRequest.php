<?php

namespace App\Http\Requests\Admin\Inventory;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Stock Counts, built from the column types of `stocktakes`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class StocktakeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('stocktake')?->id;

        return [
            'warehouse_id' => ['required', 'integer', 'exists:warehouses,id', new \App\Rules\FixedOnceLines('stocktakes', $this->route('stocktake'), 'stocktake_lines', 'stocktake_id')],
            'counted_on' => ['required', 'date', 'before_or_equal:today'],
            'remarks' => ['nullable', 'string'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'warehouse_id' => 'Warehouse',
            'counted_on' => 'Counted On',
            'remarks' => 'Remarks',
        ];
    }
}
