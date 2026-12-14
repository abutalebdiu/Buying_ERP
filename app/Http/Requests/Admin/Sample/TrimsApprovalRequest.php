<?php

namespace App\Http\Requests\Admin\Sample;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Trims Approvals, built from the column types of `trims_approvals`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class TrimsApprovalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('trimsapproval')?->id;

        return [
            'style_id' => ['required', 'integer', 'exists:styles,id'],
            'product_id' => ['required', 'integer', Rule::exists('products', 'id')->whereIn('item_type', ['trim', 'accessory', 'packing'])],
            'submitted_on' => ['required', 'date', Rule::unique('trims_approvals', 'submitted_on')->where('style_id', $this->input('style_id'))->where('product_id', $this->input('product_id'))->whereNull('deleted_at')->ignore($id)],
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
            'product_id' => 'Product',
            'submitted_on' => 'Submitted On',
            'result' => 'Result',
            'result_on' => 'Result On',
        ];
    }
}
