<?php

namespace App\Http\Requests\Admin\Sample;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Size Sets, built from the column types of `size_sets`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class SizeSetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('sizeset')?->id;

        return [
            'name' => ['required', 'string', 'max:191'],
            'buyer_id' => ['nullable', 'integer', Rule::exists('users', 'id')->whereIn('type', ['buyer', 'customer'])],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'name' => 'Name',
            'buyer_id' => 'Buyer',
        ];
    }
}
