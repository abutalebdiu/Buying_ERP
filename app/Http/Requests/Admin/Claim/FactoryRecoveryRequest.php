<?php

namespace App\Http\Requests\Admin\Claim;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Recoveries from Factory, built from the column types of `factory_recoveries`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class FactoryRecoveryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('factoryrecovery')?->id;

        return [
            'buyer_claim_id' => ['nullable', 'integer', 'exists:buyer_claims,id'],
            'factory_id' => ['required', 'integer', Rule::exists('users', 'id')->whereIn('type', ['factory']), new \App\Rules\IncomeCheck("rec_factory", $this->all(), $id)],
            'amount' => ['required', 'numeric', 'min:0.01', new \App\Rules\IncomeCheck("rec_amount", $this->all(), $id)],
            'method' => ['required', Rule::in(array_keys(['payable' => 'Deducted from factory payment', 'debit_note' => 'Debit note', 'cash' => 'Paid by the factory']))],
            'recovered_on' => ['required', 'date', 'before_or_equal:today', new \App\Rules\IncomeCheck("rec_date", $this->all(), $id)],
            'account_id' => ['nullable', 'integer', 'exists:accounts,id', \Illuminate\Validation\Rule::requiredIf(fn () => $this->input("method") === "cash"), new \App\Rules\FinanceCheck("pay_account", $this->all(), $id)],
            'remarks' => ['nullable', 'string'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'buyer_claim_id' => 'Claim',
            'factory_id' => 'Factory',
            'amount' => 'Recovered',
            'method' => 'How',
            'recovered_on' => 'Recovered On',
            'account_id' => 'Paid Into (if paid by bank)',
            'remarks' => 'Remarks',
        ];
    }
}
