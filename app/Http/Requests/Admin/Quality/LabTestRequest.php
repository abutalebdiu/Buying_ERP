<?php

namespace App\Http\Requests\Admin\Quality;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Lab Tests, built from the column types of `lab_tests`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class LabTestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('labtest')?->id;

        return [
            'order_id' => ['nullable', 'integer', 'exists:orders,id', new \App\Rules\StyleOnOrder($this->input('style_id')), new \App\Rules\OrderOpen],
            'style_id' => ['required', 'integer', 'exists:styles,id'],
            'lab_id' => ['required', 'integer', Rule::exists('users', 'id')->whereIn('type', ['lab'])],
            'test_type' => ['required', Rule::in(array_keys(['composition' => 'Fibre composition', 'color_fastness' => 'Colour fastness', 'shrinkage' => 'Dimensional stability (shrinkage)', 'pilling' => 'Pilling', 'strength' => 'Tensile / seam strength', 'weight' => 'Fabric weight (GSM)', 'ph' => 'pH value', 'azo' => 'Azo dyes / restricted chemicals', 'formaldehyde' => 'Formaldehyde', 'flammability' => 'Flammability', 'other' => 'Other']))],
            'sent_on' => ['required', 'date', 'before_or_equal:today'],
            'result_on' => ['nullable', 'date', ...($this->filled('sent_on') ? ['after_or_equal:sent_on'] : []), 'before_or_equal:today', 'required_unless:result,pending'],
            'result' => ['required', Rule::in(array_keys(['pending' => 'Waiting for result', 'pass' => 'Pass', 'fail' => 'Fail'])), \App\Support\Qc::labResultRule($this->input('result_on'))],
            'report_no' => ['nullable', 'string', 'max:60'],
            'remarks' => ['nullable', 'string'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'order_id' => 'Order',
            'style_id' => 'Style',
            'lab_id' => 'Lab',
            'test_type' => 'Test',
            'sent_on' => 'Sent On',
            'result_on' => 'Result On',
            'result' => 'Result',
            'report_no' => 'Report No.',
            'remarks' => 'Remarks',
        ];
    }
}
