<?php

namespace App\Http\Requests\Admin\Setting;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for HS Codes, built from the column types of `hs_codes`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class HsCodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('hscode')?->id;

        return [
            'code' => ['required', 'string', 'max:191', Rule::unique('hs_codes', 'code')->ignore($id)],
            'description' => ['nullable', 'string', 'max:191'],
            'uom_id' => ['nullable', 'integer', 'exists:uoms,id'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'code' => 'Code',
            'description' => 'Description',
            'uom_id' => 'UOM',
        ];
    }
}
