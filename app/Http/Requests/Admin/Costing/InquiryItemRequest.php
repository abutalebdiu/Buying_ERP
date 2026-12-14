<?php

namespace App\Http\Requests\Admin\Costing;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Inquiry Items, built from the column types of `inquiry_items`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class InquiryItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('inquiryitem')?->id;

        return [
            'inquiry_id' => ['required', 'integer', 'exists:inquiries,id'],
            'style_id' => ['required', 'integer', 'exists:styles,id', Rule::exists('styles', 'id')->whereNull('deleted_at')->where('buyer_id', \App\Models\Costing\Inquiry::find($this->input('inquiry_id'))?->buyer_id)],
            'qty' => ['required', 'numeric', 'min:1'],
            'uom_id' => ['required', 'integer', 'exists:uoms,id'],
            'target_price' => ['required', 'numeric', 'min:0'],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'inquiry_id' => 'Inquiry',
            'style_id' => 'Style',
            'qty' => 'Qty',
            'uom_id' => 'UOM',
            'target_price' => 'Target Price',
        ];
    }
}
