<?php

namespace App\Http\Requests\Admin\Logistics;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Containers, built from the column types of `containers`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class ContainerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('container')?->id;

        return [
            'shipment_id' => ['required', 'integer', 'exists:shipments,id', new \App\Rules\ShipmentOpen, function ($attribute, $value, $fail) { if (! \App\Support\Logistics::usesContainers($value)) { $fail(__("Only a sea or sea-air shipment goes in containers.")); } }],
            'container_no' => ['required', 'string', 'max:191', new \App\Rules\ContainerNumber($this->input("shipment_id"), $this->route("container"))],
            'seal_no' => ['required', 'string', 'max:191', 'regex:/^[A-Za-z0-9][A-Za-z0-9\\-\\/]{3,19}$/'],
            'size' => ['required', Rule::in(array_keys(['20GP' => '20 ft standard', '40GP' => '40 ft standard', '40HC' => '40 ft high cube', '45HC' => '45 ft high cube', '20RF' => '20 ft reefer', '40RF' => '40 ft reefer']))],
            'cbm' => ['required', 'numeric', 'min:0.01', 'max:86', function ($attribute, $value, $fail) { $cap = \App\Support\Logistics::capacity($this->input("size")); if ($cap && is_numeric($value) && (float) $value > $cap) { $fail(__("A :s container holds at most :c CBM.", ["s" => $this->input("size"), "c" => $cap])); } }],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'shipment_id' => 'Shipment',
            'container_no' => 'Container No.',
            'seal_no' => 'Seal No.',
            'size' => 'Size',
            'cbm' => 'Loaded Volume (CBM)',
        ];
    }
}
