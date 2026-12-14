<?php

namespace App\Http\Requests\Admin\Quality;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for CAPAs, built from the column types of `capas`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class CapaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('capa')?->id;

        return [
            'inspection_id' => ['required', 'integer', 'exists:inspections,id', new \App\Rules\InspectionState(true)],
            'root_cause' => ['nullable', 'string'],
            'action' => ['required', 'string', 'min:10'],
            'owner_id' => ['required', 'integer', 'exists:employees,id'],
            'due_on' => ['required', 'date', new \App\Rules\NotBeforeInspection($this->input('inspection_id'))],
            'closed_on' => ['nullable', 'date', 'before_or_equal:today', new \App\Rules\NotBeforeInspection($this->input('inspection_id'))],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'inspection_id' => 'Inspection',
            'root_cause' => 'Root Cause',
            'action' => 'Corrective Action',
            'owner_id' => 'Responsible',
            'due_on' => 'Due On',
            'closed_on' => 'Closed On',
        ];
    }
}
