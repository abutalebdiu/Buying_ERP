<?php

namespace App\Http\Requests\Admin\Sample;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Size Set Items, built from the column types of `size_set_items`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class SizeSetItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('sizesetitem')?->id;

        return [
            'size_set_id' => ['required', 'integer', 'exists:size_sets,id'],
            'size_id' => ['required', 'integer', 'exists:sizes,id', Rule::unique('size_set_items', 'size_id')->where('size_set_id', $this->input('size_set_id'))->ignore($id)],
            'sort' => ['required', 'integer', 'min:1'],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'size_set_id' => 'Size Set',
            'size_id' => 'Size',
            'sort' => 'Sort',
        ];
    }
}
