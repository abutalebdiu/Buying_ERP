<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Add / edit validation for both customers and suppliers. */
class PartyRequest extends FormRequest
{
    /** 7 to 15 digits, optionally starting with +. */
    private const MOBILE = '/^\+?\d{7,15}$/';

    public function authorize(): bool
    {
        // Route access is already decided by the admin + permission middleware.
        return true;
    }

    private function isCustomer(): bool
    {
        return $this->routeIs('admin.customers.*');
    }

    /** The record being edited, or null on the add screen. */
    private function current(): ?User
    {
        if (!$this->route('id')) {
            return null;
        }

        // A customer's form must never rewrite a supplier, or the reverse.
        return User::where('type', $this->isCustomer() ? 'customer' : 'supplier')->findOrFail($this->route('id'));
    }

    protected function prepareForValidation(): void
    {
        $clean = [];

        if (is_string($this->mobile)) {
            // "01711-222 333" is the same number as "01711222333".
            $clean['mobile'] = preg_replace('/[\s\-()]+/', '', $this->mobile);
        }

        if (is_string($this->email)) {
            $clean['email'] = strtolower($this->email);
        }

        if ($this->isCustomer()) {
            $clean['subscribe'] = $this->subscribe ?: 'No';
            $clean['term']      = $this->term ?: 'NA';
        }

        $this->merge($clean);
    }

    public function rules(): array
    {
        $current = $this->current();

        // Older records hold placeholder numbers; they stay editable as long as
        // the number itself is not being changed.
        $mobile = ['required', 'string', 'max:20', Rule::unique('users', 'mobile')->ignore($current?->id)];

        if (!$current || $this->mobile !== $current->mobile) {
            $mobile[] = 'regex:' . self::MOBILE;
        }

        $rules = [
            'name'         => 'required|string|min:2|max:100',
            'company_name' => 'required|string|min:2|max:100',
            'mobile'       => $mobile,
            'email'        => ['nullable', 'email:rfc', 'max:100', Rule::unique('users', 'email')->ignore($current?->id)],
            'address'      => 'nullable|string|max:500',
            'opening'      => 'nullable|numeric|between:-999999999,999999999',
        ];

        if (!$current) {
            $rules['password'] = 'nullable|string|min:6|max:100';
        }

        if ($this->isCustomer()) {
            $rules += [
                'short_company_name' => 'nullable|string|max:50',
                'subscribe'          => 'required|in:Yes,No',
                'term'               => ['required', 'in:NA,Monthly,Yearly', Rule::when($this->subscribe === 'Yes', 'not_in:NA')],
                'amount'             => 'nullable|numeric|min:0|max:999999999',
                // The rates the monthly service bill is raised with.
                'service_vat'        => 'nullable|numeric|min:0|max:100',
                'service_ait'        => 'nullable|numeric|min:0|max:99.99',
            ];
        }

        return $rules;
    }

    public function attributes(): array
    {
        return [
            'company_name'       => 'company name',
            'short_company_name' => 'company short form',
            'mobile'             => 'mobile number',
            'opening'            => $this->isCustomer() ? 'opening due' : 'opening payable',
            'amount'             => 'subscription amount',
            'service_vat'        => 'service VAT percentage',
            'service_ait'        => 'service AIT percentage',
        ];
    }

    public function messages(): array
    {
        return [
            'mobile.regex' => 'Enter a valid mobile number: 7 to 15 digits, with an optional + in front.',
            'mobile.unique' => 'This mobile number already belongs to another customer or supplier.',
            'email.unique'  => 'This email already belongs to another customer or supplier.',
            'term.not_in'   => 'Choose Monthly or Yearly for a subscribed customer.',
        ];
    }
}
