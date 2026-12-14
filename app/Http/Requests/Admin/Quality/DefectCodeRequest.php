<?php

namespace App\Http\Requests\Admin\Quality;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Defect Codes, built from the column types of `defect_codes`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class DefectCodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('defectcode')?->id;

        return [
            'code' => ['required', 'string', 'max:30', Rule::unique('defect_codes', 'code')->ignore($id)],
            'name' => ['required', 'string', 'max:191'],
            'name_bn' => ['nullable', 'string', 'max:191'],
            'severity' => ['required', Rule::in(array_keys(['critical' => 'Critical', 'major' => 'Major', 'minor' => 'Minor']))],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'code' => 'Code',
            'name' => 'Name',
            'name_bn' => 'Name (Bangla)',
            'severity' => 'Severity',
        ];
    }
}
