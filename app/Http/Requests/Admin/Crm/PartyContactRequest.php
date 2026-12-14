<?php

namespace App\Http\Requests\Admin\Crm;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Party Contacts, built from the column types of `party_contacts`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class PartyContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('partycontact')?->id;

        return [
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'name' => ['required', 'string', 'max:191'],
            'designation' => ['nullable', 'string', 'max:191'],
            'email' => ['nullable', 'email', 'string', 'max:191'],
            'phone' => ['nullable', 'string', 'max:191', 'regex:/^\\+?[0-9][0-9\\s\\-()]{6,19}$/'],
            'is_primary' => ['required', 'boolean'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'user_id' => 'Party',
            'name' => 'Name',
            'designation' => 'Designation',
            'email' => 'Email',
            'phone' => 'Phone',
            'is_primary' => 'Is Primary',
        ];
    }
}
