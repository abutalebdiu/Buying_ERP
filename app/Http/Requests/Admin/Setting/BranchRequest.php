<?php

namespace App\Http\Requests\Admin\Setting;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Branches, built from the column types of `branches`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class BranchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('branch')?->id;

        return [
            'code' => ['required', 'string', 'max:30', Rule::unique('branches', 'code')->ignore($id)],
            'name' => ['required', 'string', 'max:191'],
            'name_bn' => ['nullable', 'string', 'max:191'],
            'address' => ['nullable', 'string'],
            'phone' => ['nullable', 'string', 'max:191'],
            'is_head_office' => ['required', 'boolean'],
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
            'address' => 'Address',
            'phone' => 'Phone',
            'is_head_office' => 'Is Head Office',
        ];
    }
}
