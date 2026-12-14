<?php

namespace App\Http\Requests\Admin\Inventory;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Bins, built from the column types of `bins`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class BinRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('bin')?->id;

        return [
            'warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            'code' => ['required', 'string', 'max:30', Rule::unique('bins', 'code')->where('warehouse_id', $this->input('warehouse_id'))->ignore($id)],
            'name' => ['required', 'string', 'max:191'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'warehouse_id' => 'Warehouse',
            'code' => 'Bin Code',
            'name' => 'Bin Name',
        ];
    }
}
