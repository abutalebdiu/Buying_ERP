<?php

namespace App\Http\Requests\Admin\Quality;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for AQL Plans, built from the column types of `aql_plans`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class AqlPlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('aqlplan')?->id;

        return [
            'name' => ['required', 'string', 'max:191'],
            'inspection_level' => ['required', Rule::in(array_keys(['I' => 'General I', 'II' => 'General II', 'III' => 'General III', 'S-1' => 'Special S-1', 'S-2' => 'Special S-2', 'S-3' => 'Special S-3', 'S-4' => 'Special S-4']))],
            'aql_critical' => ['required', 'numeric', 'min:0', new \App\Rules\AqlValue, 'lte:aql_major'],
            'aql_major' => ['required', 'numeric', 'min:0', new \App\Rules\AqlValue, 'lte:aql_minor'],
            'aql_minor' => ['required', 'numeric', 'min:0', new \App\Rules\AqlValue, 'gt:0'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'name' => 'Name',
            'inspection_level' => 'Inspection Level',
            'aql_critical' => 'Critical AQL',
            'aql_major' => 'Major AQL',
            'aql_minor' => 'Minor AQL',
        ];
    }
}
