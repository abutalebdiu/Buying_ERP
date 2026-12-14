<?php

namespace App\Http\Requests\Admin\HR;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Holidays, built from the column types of `holidays`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class HolidayRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('holiday')?->id;

        return [
            'holiday_on' => ['required', 'date', Rule::unique('holidays', 'holiday_on')->ignore($id)],
            'name' => ['required', 'string', 'max:191'],
            'type' => ['nullable', Rule::in(array_keys(['public' => 'Public holiday', 'festival' => 'Festival', 'weekly' => 'Weekly off', 'company' => 'Company holiday']))],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'holiday_on' => 'Date',
            'name' => 'Name',
            'type' => 'Type',
        ];
    }
}
