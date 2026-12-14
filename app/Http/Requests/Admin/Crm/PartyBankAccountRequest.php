<?php

namespace App\Http\Requests\Admin\Crm;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Party Bank Accounts, built from the column types of `party_bank_accounts`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class PartyBankAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('partybankaccount')?->id;

        return [
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'bank_name' => ['required', 'string', 'max:191'],
            'branch_name' => ['nullable', 'string', 'max:191'],
            'account_name' => ['required', 'string', 'max:191'],
            'account_no' => ['required', 'string', 'max:191'],
            'swift' => ['nullable', 'string', 'max:191', 'regex:/^[A-Z]{6}[A-Z0-9]{2}([A-Z0-9]{3})?$/'],
            'currency_id' => ['nullable', 'integer', 'exists:currencies,id'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'user_id' => 'Party',
            'bank_name' => 'Bank Name',
            'branch_name' => 'Branch Name',
            'account_name' => 'Account Name',
            'account_no' => 'Account No.',
            'swift' => 'SWIFT',
            'currency_id' => 'Currency',
        ];
    }
}
