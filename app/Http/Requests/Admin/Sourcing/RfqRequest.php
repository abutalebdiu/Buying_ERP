<?php

namespace App\Http\Requests\Admin\Sourcing;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for RFQs, built from the column types of `rfqs`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class RfqRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('rfq')?->id;

        return [
            'code' => ['required', 'string', 'max:30', Rule::unique('rfqs', 'code')->ignore($id)],
            'style_id' => ['required', 'integer', 'exists:styles,id'],
            'order_id' => ['nullable', 'integer', 'exists:orders,id', Rule::exists('order_details', 'order_id')->whereNull('deleted_at')->where('style_id', $this->input('style_id')), new \App\Rules\OrderOpen],
            'qty' => ['required', 'numeric', 'min:1'],
            'due_on' => ['required', 'date'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'code' => 'RFQ No.',
            'style_id' => 'Style',
            'order_id' => 'Order',
            'qty' => 'Qty',
            'due_on' => 'Quotes Due On',
        ];
    }
}
