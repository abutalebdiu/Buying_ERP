<?php

namespace App\Http\Requests\Admin\HR;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Travel Requests, built from the column types of `travel_requests`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class TravelRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('travelrequest')?->id;

        return [
            'employee_id' => ['required', 'integer', 'exists:employees,id', new \App\Rules\HrCheck("trip_employee", $this->all(), $id)],
            'purpose' => ['required', 'string', 'max:191', 'min:3', new \App\Rules\HrCheck("trip_lock", $this->all(), $id)],
            'destination' => ['required', 'string', 'max:191', 'min:2'],
            'from_on' => ['required', 'date', new \App\Rules\HrCheck("trip_dates", $this->all(), $id)],
            'to_on' => ['required', 'date', ...($this->filled('from_on') ? ['after_or_equal:from_on'] : [])],
            'travel_mode' => ['required', Rule::in(array_keys(['air' => 'Air', 'train' => 'Train', 'bus' => 'Bus', 'launch' => 'Launch / ship', 'car' => 'Hired car', 'office_vehicle' => 'Office vehicle', 'other' => 'Other']))],
            'vehicle_id' => ['nullable', 'integer', 'exists:vehicles,id', new \App\Rules\HrCheck("trip_vehicle", $this->all(), $id)],
            'estimated_cost' => ['required', 'numeric', 'min:0'],
            'advance' => ['required', 'numeric', 'min:0', new \App\Rules\HrCheck("trip_advance", $this->all(), $id)],
            'remarks' => ['nullable', 'string'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function messages(): array
    {
        return ['to_on.after_or_equal' => __('The trip cannot end before the day it starts.')];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'employee_id' => 'Employee',
            'purpose' => 'Purpose',
            'destination' => 'Destination',
            'from_on' => 'Leaving On',
            'to_on' => 'Back On',
            'travel_mode' => 'Travel By',
            'vehicle_id' => 'Office Vehicle',
            'estimated_cost' => 'Expected Cost (BDT)',
            'advance' => 'Advance (BDT)',
            'remarks' => 'Remarks',
        ];
    }
}
