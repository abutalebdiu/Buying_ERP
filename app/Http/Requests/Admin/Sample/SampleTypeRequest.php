<?php

namespace App\Http\Requests\Admin\Sample;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Sample Types, built from the column types of `sample_types`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class SampleTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('sampletype')?->id;

        return [
            'code' => ['required', 'string', 'max:30', Rule::unique('sample_types', 'code')->ignore($id)],
            'name' => ['required', 'string', 'max:191'],
            'sort' => ['nullable', 'integer', 'min:0'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'code' => 'Code',
            'name' => 'Name',
            'sort' => 'Sort',
        ];
    }
}
