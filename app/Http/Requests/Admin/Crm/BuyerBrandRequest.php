<?php

namespace App\Http\Requests\Admin\Crm;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Buyer Brands, built from the column types of `buyer_brands`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class BuyerBrandRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('buyerbrand')?->id;

        return [
            'buyer_id' => ['required', 'integer', Rule::exists('users', 'id')->whereIn('type', ['buyer', 'customer'])],
            'name' => ['required', 'string', 'max:191'],
            'code' => ['nullable', 'string', 'max:30'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'buyer_id' => 'Buyer',
            'name' => 'Name',
            'code' => 'Code',
        ];
    }
}
