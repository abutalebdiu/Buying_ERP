<?php

namespace App\Http\Requests\Admin\Setting;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Incoterms, built from the column types of `incoterms`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class IncotermRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('incoterm')?->id;

        return [
            'code' => ['required', 'string', 'max:30', Rule::unique('incoterms', 'code')->ignore($id)],
            'name' => ['required', 'string', 'max:191'],
            'version' => ['nullable', 'string', 'max:191'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'code' => 'Code',
            'name' => 'Name',
            'version' => 'Version',
        ];
    }
}
