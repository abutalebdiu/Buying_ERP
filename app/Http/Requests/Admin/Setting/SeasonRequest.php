<?php

namespace App\Http\Requests\Admin\Setting;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Seasons, built from the column types of `seasons`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class SeasonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('season')?->id;

        return [
            'code' => ['required', 'string', 'max:30', Rule::unique('seasons', 'code')->ignore($id)],
            'name' => ['required', 'string', 'max:191'],
            'year' => ['nullable', 'integer', 'min:0'],
            'starts_on' => ['nullable', 'date'],
            'ends_on' => ['nullable', 'date', ...($this->filled('starts_on') ? ['after_or_equal:starts_on'] : [])],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'code' => 'Code',
            'name' => 'Name',
            'year' => 'Year',
            'starts_on' => 'Starts On',
            'ends_on' => 'Ends On',
        ];
    }
}
