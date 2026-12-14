<?php

namespace App\Http\Requests\Admin\Setting;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Units of Measure, built from the column types of `uoms`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class UomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('uom')?->id;

        return [
            'code' => ['required', 'string', 'max:30', Rule::unique('uoms', 'code')->ignore($id)],
            'name' => ['required', 'string', 'max:191'],
            'base_uom_id' => ['nullable', 'integer', 'exists:uoms,id', Rule::notIn(array_filter([$id]))],
            'factor' => ['required', 'numeric', 'min:0'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'code' => 'Code',
            'name' => 'Name',
            'base_uom_id' => 'Base UOM',
            'factor' => 'Factor',
        ];
    }
}
