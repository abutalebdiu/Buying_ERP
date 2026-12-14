<?php

namespace App\Http\Requests\Admin\Setting;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Cost Centers, built from the column types of `cost_centers`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class CostCenterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('costcenter')?->id;

        return [
            'code' => ['required', 'string', 'max:30', Rule::unique('cost_centers', 'code')->ignore($id)],
            'name' => ['required', 'string', 'max:191'],
            'name_bn' => ['nullable', 'string', 'max:191'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'parent_id' => ['nullable', 'integer', 'exists:cost_centers,id', Rule::notIn(array_filter([$id]))],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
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
            'branch_id' => 'Branch',
            'parent_id' => 'Parent',
            'department_id' => 'Department',
        ];
    }
}
