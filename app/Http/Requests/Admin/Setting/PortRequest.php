<?php

namespace App\Http\Requests\Admin\Setting;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Ports, built from the column types of `ports`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class PortRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('port')?->id;

        return [
            'code' => ['required', 'string', 'max:30', Rule::unique('ports', 'code')->ignore($id)],
            'name' => ['required', 'string', 'max:191'],
            'country_id' => ['nullable', 'integer', 'exists:countries,id'],
            'type' => ['nullable', Rule::in(array_keys(['sea' => 'Sea port', 'air' => 'Airport', 'land' => 'Land port']))],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'code' => 'Code',
            'name' => 'Name',
            'country_id' => 'Country',
            'type' => 'Type',
        ];
    }
}
