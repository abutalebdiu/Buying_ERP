<?php

namespace App\Http\Requests\Admin\HR;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Vehicles, built from the column types of `vehicles`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class VehicleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('vehicle')?->id;

        return [
            'reg_no' => ['required', 'string', 'max:191', Rule::unique('vehicles', 'reg_no')->ignore($id)],
            'model' => ['nullable', 'string', 'max:191'],
            'driver_id' => ['nullable', 'integer', 'exists:employees,id'],
            'fitness_expires_on' => ['nullable', 'date'],
            'tax_token_expires_on' => ['nullable', 'date'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'reg_no' => 'Reg. No.',
            'model' => 'Model',
            'driver_id' => 'Driver',
            'fitness_expires_on' => 'Fitness Expires On',
            'tax_token_expires_on' => 'Tax Token Expires On',
        ];
    }
}
