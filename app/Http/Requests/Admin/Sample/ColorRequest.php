<?php

namespace App\Http\Requests\Admin\Sample;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Colors, built from the column types of `colors`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class ColorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('color')?->id;

        return [
            'code' => ['required', 'string', 'max:30', Rule::unique('colors', 'code')->ignore($id)],
            'name' => ['required', 'string', 'max:191'],
            'pantone' => ['nullable', 'string', 'max:191'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'code' => 'Code',
            'name' => 'Name',
            'pantone' => 'Pantone',
        ];
    }
}
