<?php

namespace App\Http\Requests\Admin\Sample;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Lab Dips, built from the column types of `lab_dips`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class LabDipRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('labdip')?->id;

        return [
            'style_id' => ['required', 'integer', 'exists:styles,id'],
            'color_id' => ['required', 'integer', 'exists:colors,id'],
            'factory_id' => ['nullable', 'integer', Rule::exists('users', 'id')->whereIn('type', ['factory'])],
            'submit_no' => ['required', 'integer', 'min:1', 'max:99', Rule::unique('lab_dips', 'submit_no')->where('style_id', $this->input('style_id'))->where('color_id', $this->input('color_id'))->whereNull('deleted_at')->ignore($id)],
            'submitted_on' => ['required', 'date'],
            'result' => ['nullable', Rule::in(array_keys(['pending' => 'Pending', 'approved' => 'Approved', 'approved_with_comments' => 'Approved with comments', 'resubmit' => 'Resubmit', 'rejected' => 'Rejected']))],
            'result_on' => ['nullable', 'date', ...($this->filled('submitted_on') ? ['after_or_equal:submitted_on'] : [])],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'style_id' => 'Style',
            'color_id' => 'Color',
            'factory_id' => 'Factory',
            'submit_no' => 'Submit No',
            'submitted_on' => 'Submitted On',
            'result' => 'Result',
            'result_on' => 'Result On',
        ];
    }
}
