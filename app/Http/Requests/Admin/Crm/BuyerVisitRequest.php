<?php

namespace App\Http\Requests\Admin\Crm;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Buyer Visits, built from the column types of `buyer_visits`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class BuyerVisitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('buyervisit')?->id;

        return [
            'code' => ['required', 'string', 'max:30', Rule::unique('buyer_visits', 'code')->ignore($id)],
            'buyer_id' => ['required', 'integer', Rule::exists('users', 'id')->whereIn('type', ['buyer', 'customer'])],
            'purpose' => ['nullable', 'string', 'max:191'],
            'arrive_on' => ['required', 'date'],
            'leave_on' => ['nullable', 'date', ...($this->filled('arrive_on') ? ['after_or_equal:arrive_on'] : [])],
            'host_id' => ['nullable', 'integer', 'exists:employees,id'],
            'recoverable' => ['required', 'boolean'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'code' => 'Code',
            'buyer_id' => 'Buyer',
            'purpose' => 'Purpose',
            'arrive_on' => 'Arrive On',
            'leave_on' => 'Leave On',
            'host_id' => 'Host',
            'recoverable' => 'Recoverable',
        ];
    }
}
