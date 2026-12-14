<?php

namespace App\Http\Requests\Admin\Quality;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Inspection Defects, built from the column types of `inspection_defects`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class InspectionDefectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('inspectiondefect')?->id;

        return [
            'inspection_id' => ['required', 'integer', 'exists:inspections,id', new \App\Rules\InspectionState(false)],
            'defect_code_id' => ['required', 'integer', 'exists:defect_codes,id', Rule::unique('inspection_defects', 'defect_code_id')->where('inspection_id', $this->input('inspection_id'))->ignore($id)],
            'severity' => ['nullable', Rule::in(array_keys(['critical' => 'Critical', 'major' => 'Major', 'minor' => 'Minor']))],
            'qty' => ['required', 'integer', 'min:1'],
            'remark' => ['nullable', 'string', 'max:191'],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'inspection_id' => 'Inspection',
            'defect_code_id' => 'Defect',
            'severity' => 'Severity',
            'qty' => 'Found',
            'remark' => 'Remark',
        ];
    }
}
