<?php

namespace App\Http\Requests\Admin\Crm;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Party Addresses, built from the column types of `party_addresses`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class PartyAddressRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('partyaddress')?->id;

        return [
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'type' => ['required', Rule::in(array_keys(['bill_to' => 'Bill to', 'ship_to' => 'Ship to', 'notify' => 'Notify party', 'office' => 'Office', 'factory' => 'Factory', 'warehouse' => 'Warehouse']))],
            'address' => ['required', 'string'],
            'country_id' => ['nullable', 'integer', 'exists:countries,id'],
            'port_id' => ['nullable', 'integer', 'exists:ports,id'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'user_id' => 'Party',
            'type' => 'Type',
            'address' => 'Address',
            'country_id' => 'Country',
            'port_id' => 'Port',
        ];
    }
}
