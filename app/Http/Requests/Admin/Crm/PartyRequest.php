<?php

namespace App\Http\Requests\Admin\Crm;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Add / edit a party: buyer, factory, supplier, forwarder, C&F agent, bank, lab, agent, hotel, transport. */
class PartyRequest extends FormRequest
{
    /** Types this screen may create. Customers and suppliers keep their own screens for balances. */
    public const NEW_TYPES = ['buyer', 'factory', 'forwarder', 'cnf', 'bank', 'lab', 'inspection', 'agent', 'hotel', 'transport', 'service'];

    public const TYPES = [
        'buyer' => 'Buyer', 'customer' => 'Customer', 'factory' => 'Factory', 'supplier' => 'Supplier',
        'forwarder' => 'Freight forwarder', 'cnf' => 'C&F agent', 'bank' => 'Bank', 'lab' => 'Testing lab',
        'inspection' => 'Inspection company',
        'agent' => 'Agent', 'hotel' => 'Hotel', 'transport' => 'Transport', 'service' => 'Service provider',
    ];

    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    protected function prepareForValidation(): void
    {
        $clean = [];
        if (is_string($this->mobile)) {
            // "01711-222 333" is the same number as "01711222333".
            $clean['mobile'] = preg_replace('/[\s\-()]+/', '', $this->mobile);
        }
        if (is_string($this->email)) {
            $clean['email'] = strtolower(trim($this->email));
        }
        if (is_string($this->code)) {
            $clean['code'] = strtoupper(trim($this->code));
        }
        $clean['is_bonded'] = $this->boolean('is_bonded') ? 1 : 0;
        $this->merge($clean);
    }

    public function rules(): array
    {
        /** @var User|null $party */
        $party = $this->route('party');
        $id = $party?->id;

        // A customer or supplier keeps its type here; the other types can move between each other.
        $types = $party && in_array($party->type, ['customer', 'supplier']) ? [$party->type] : self::NEW_TYPES;

        return [
            'type' => ['required', Rule::in($types)],
            'code' => ['required', 'string', 'max:30', 'regex:/^[A-Z0-9][A-Z0-9\-\/_.]*$/', Rule::unique('users', 'code')->ignore($id)],
            'company_name' => ['required', 'string', 'min:2', 'max:191'],
            'short_company_name' => ['nullable', 'string', 'max:100'],
            'name' => ['required', 'string', 'min:2', 'max:191'],
            'email' => ['nullable', 'email:rfc', 'max:191', Rule::unique('users', 'email')->ignore($id)],
            'mobile' => ['nullable', 'string', 'max:20', 'regex:/^\+?\d{7,15}$/', Rule::unique('users', 'mobile')->ignore($id)],
            'country_id' => ['nullable', 'integer', 'exists:countries,id'],
            'currency_id' => ['nullable', 'integer', 'exists:currencies,id'],
            'payment_term_id' => ['nullable', 'integer', 'exists:payment_terms,id'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'credit_limit' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'is_bonded' => ['required', 'boolean'],
            'bond_licence_no' => ['nullable', 'required_if:is_bonded,1', 'string', 'max:191'],
            'bond_expires_on' => ['nullable', 'required_if:is_bonded,1', 'date'],
            'address' => ['nullable', 'string', 'max:500'],
            'status' => ['sometimes', 'required', Rule::in(['1', '0'])],
        ];
    }

    public function attributes(): array
    {
        return [
            'type' => 'Party Type', 'code' => 'Code', 'company_name' => 'Company Name', 'short_company_name' => 'Short Name',
            'name' => 'Contact Person', 'email' => 'Email', 'mobile' => 'Mobile', 'country_id' => 'Country',
            'currency_id' => 'Currency', 'payment_term_id' => 'Payment Term', 'branch_id' => 'Branch',
            'credit_limit' => 'Credit Limit', 'is_bonded' => 'Bonded', 'bond_licence_no' => 'Bond Licence No.',
            'bond_expires_on' => 'Bond Expires On', 'address' => 'Address',
        ];
    }

    public function messages(): array
    {
        return [
            'code.regex' => 'The Code may use capital letters, numbers and - / _ . only.',
            'mobile.regex' => 'The Mobile must be 7 to 15 digits, optionally starting with +.',
            'bond_licence_no.required_if' => 'The Bond Licence No. is required for a bonded party.',
            'bond_expires_on.required_if' => 'The Bond Expires On is required for a bonded party.',
        ];
    }
}
