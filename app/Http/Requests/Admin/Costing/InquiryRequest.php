<?php

namespace App\Http\Requests\Admin\Costing;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Inquiries, built from the column types of `inquiries`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class InquiryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('inquiry')?->id;

        return [
            'code' => ['required', 'string', 'max:30', Rule::unique('inquiries', 'code')->ignore($id)],
            'buyer_id' => ['required', 'integer', Rule::exists('users', 'id')->whereIn('type', ['buyer', 'customer'])],
            'received_on' => ['required', 'date'],
            'due_on' => ['nullable', 'date', ...($this->filled('received_on') ? ['after_or_equal:received_on'] : [])],
            'season_id' => ['nullable', 'integer', 'exists:seasons,id'],
            'merchandiser_id' => ['nullable', 'integer', 'exists:employees,id'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'code' => 'Code',
            'buyer_id' => 'Buyer',
            'received_on' => 'Received On',
            'due_on' => 'Due On',
            'season_id' => 'Season',
            'merchandiser_id' => 'Merchandiser',
        ];
    }
}
