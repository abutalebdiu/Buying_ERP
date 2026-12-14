<?php

namespace App\Http\Requests\Admin\Inventory;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Lots, built from the column types of `lots`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class LotRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('lot')?->id;

        return [
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'code' => ['required', 'string', 'max:30', Rule::unique('lots', 'code')->where('product_id', $this->input('product_id'))->ignore($id)],
            'received_on' => ['required', 'date', 'before_or_equal:today'],
            'expires_on' => ['nullable', 'date', ...($this->filled('received_on') ? ['after_or_equal:received_on'] : [])],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'product_id' => 'Product',
            'code' => 'Lot No.',
            'received_on' => 'Received On',
            'expires_on' => 'Expires On',
        ];
    }
}
