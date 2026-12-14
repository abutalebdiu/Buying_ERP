<?php

namespace App\Http\Requests\Admin\Sample;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Samples, built from the column types of `samples`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class SampleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('sample')?->id;

        return [
            'code' => ['required', 'string', 'max:30', Rule::unique('samples', 'code')->ignore($id)],
            'style_id' => ['required', 'integer', 'exists:styles,id'],
            'sample_type_id' => ['required', 'integer', 'exists:sample_types,id'],
            'factory_id' => ['nullable', 'integer', Rule::exists('users', 'id')->whereIn('type', ['factory'])],
            'qty' => ['required', 'numeric', 'min:1'],
            'required_on' => ['required', 'date'],
            'sent_on' => ['nullable', 'date'],
            'courier' => ['nullable', 'string', 'max:191'],
            'awb_no' => ['nullable', 'string', 'max:191'],
            'merchandiser_id' => ['nullable', 'integer', 'exists:employees,id'],
            'result' => ['nullable', Rule::in(array_keys(['pending' => 'Pending', 'approved' => 'Approved', 'approved_with_comments' => 'Approved with comments', 'resubmit' => 'Resubmit', 'rejected' => 'Rejected']))],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'code' => 'Code',
            'style_id' => 'Style',
            'sample_type_id' => 'Sample Type',
            'factory_id' => 'Factory',
            'qty' => 'Qty',
            'required_on' => 'Required On',
            'sent_on' => 'Sent On',
            'courier' => 'Courier',
            'awb_no' => 'Awb No',
            'merchandiser_id' => 'Merchandiser',
            'result' => 'Result',
        ];
    }
}
