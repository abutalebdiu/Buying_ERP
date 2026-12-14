<?php

namespace App\Http\Requests\Admin\Costing;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Cost Heads, built from the column types of `cost_heads`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class CostHeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('costhead')?->id;

        return [
            'code' => ['required', 'string', 'max:30', Rule::unique('cost_heads', 'code')->ignore($id)],
            'name' => ['required', 'string', 'max:191'],
            'name_bn' => ['nullable', 'string', 'max:191'],
            'group' => ['nullable', Rule::in(array_keys(['fabric' => 'Fabric', 'trims' => 'Trims & accessories', 'cm' => 'CM (making)', 'wash' => 'Washing', 'print' => 'Print & embroidery', 'test' => 'Testing', 'freight' => 'Freight', 'commission' => 'Commission', 'other' => 'Other']))],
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
            'name_bn' => 'Name (Bangla)',
            'group' => 'Group',
            'sort' => 'Sort',
        ];
    }
}
