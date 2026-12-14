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
            'reg_no' => ['required', 'string', 'max:191', 'regex:/^[A-Za-z][A-Za-z0-9 \\-]{3,39}$/', Rule::unique('vehicles', 'reg_no')->ignore($id)->whereNull('deleted_at')],
            'model' => ['required', 'string', 'max:191'],
            'fuel_type' => ['required', Rule::in(array_keys(['octane' => 'Octane', 'petrol' => 'Petrol', 'diesel' => 'Diesel', 'cng' => 'CNG', 'lpg' => 'LPG', 'hybrid' => 'Hybrid', 'electric' => 'Electric']))],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'asset_id' => ['nullable', 'integer', 'exists:assets,id', new \App\Rules\HrCheck("vehicle_asset", $this->all(), $id)],
            'driver_id' => ['nullable', 'integer', 'exists:employees,id', new \App\Rules\HrCheck("vehicle_driver", $this->all(), $id)],
            'fitness_expires_on' => ['nullable', 'date', new \App\Rules\HrCheck("paper_date", $this->all(), $id)],
            'tax_token_expires_on' => ['nullable', 'date', new \App\Rules\HrCheck("paper_date", $this->all(), $id)],
            'insurance_expires_on' => ['nullable', 'date', new \App\Rules\HrCheck("paper_date", $this->all(), $id)],
            'route_permit_expires_on' => ['nullable', 'date', new \App\Rules\HrCheck("paper_date", $this->all(), $id)],
            'remarks' => ['nullable', 'string'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'reg_no' => 'Registration No.',
            'model' => 'Make & Model',
            'fuel_type' => 'Fuel',
            'branch_id' => 'Branch',
            'asset_id' => 'Fixed Asset (optional)',
            'driver_id' => 'Driver',
            'fitness_expires_on' => 'Fitness Expires On',
            'tax_token_expires_on' => 'Tax Token Expires On',
            'insurance_expires_on' => 'Insurance Expires On',
            'route_permit_expires_on' => 'Route Permit Expires On',
            'remarks' => 'Remarks',
        ];
    }
}
